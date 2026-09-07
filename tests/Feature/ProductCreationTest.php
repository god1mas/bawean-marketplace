<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\Catalog\ProductImageStorage;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ProductCreationTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    public function test_owner_can_create_a_draft_with_reencoded_ordered_images(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $seller = $this->createSeller($user);
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);

        $response = $this->actingAs($user)->post(route('seller.products.store'), $this->validPayload($category->id, [
            UploadedFile::fake()->image('depan.jpg', 800, 600),
            UploadedFile::fake()->image('samping.png', 800, 600),
        ]));

        $response->assertRedirect(route('seller.products.index'));
        $product = Product::query()->sole();
        $this->assertSame($seller->id, $product->seller_profile_id);
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame(ProductModerationStatus::None, $product->moderation_status);
        $this->assertNull($product->published_at);
        $this->assertNull($product->expires_at);
        $this->assertNotSame('slug-dari-client', $product->slug);
        $this->assertCount(2, $product->images);
        $this->assertTrue($product->images[0]->is_primary);
        $this->assertFalse($product->images[1]->is_primary);
        $this->assertSame([0, 1], $product->images->pluck('sort_order')->all());
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());

        foreach ($product->images as $image) {
            Storage::disk('public')->assertExists($image->path);
            $this->assertStringEndsWith('.webp', $image->path);
            $info = getimagesizefromstring(Storage::disk('public')->get($image->path));
            $this->assertIsArray($info);
            $this->assertSame('image/webp', $info['mime']);
        }
    }

    public function test_creation_never_trusts_owner_or_lifecycle_fields_from_the_client(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $this->createSeller($owner);
        $otherSeller = $this->createSeller();
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $payload = $this->validPayload($category->id);
        $payload += [
            'seller_profile_id' => $otherSeller->id,
            'slug' => 'slug-dari-client',
            'status' => ProductStatus::Active->value,
            'moderation_status' => ProductModerationStatus::None->value,
            'published_at' => now()->toDateTimeString(),
            'expires_at' => now()->addYear()->toDateTimeString(),
            'is_featured' => '1',
            'view_count' => 99999,
            'image_path' => '../../private/secret.jpg',
        ];

        $this->actingAs($owner)
            ->from(route('seller.products.create'))
            ->post(route('seller.products.store'), $payload)
            ->assertRedirect(route('seller.products.create'))
            ->assertSessionHasErrors([
                'seller_profile_id', 'slug', 'status', 'moderation_status', 'published_at',
                'expires_at', 'is_featured', 'view_count', 'image_path',
            ]);

        $this->assertDatabaseCount('products', 0);
        Storage::disk('public')->assertDirectoryEmpty('/');
    }

    public function test_personal_seller_cannot_create_umkm_product_or_use_incompatible_category(): void
    {
        $user = User::factory()->create();
        $this->createSeller($user);
        $umkmCategory = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $pasarCategory = $this->createCategory(CategoryMarketplaceScope::Pasar);

        $this->actingAs($user)
            ->post(route('seller.products.store'), $this->validPayload($umkmCategory->id, space: ProductListingSpace::Umkm))
            ->assertForbidden();
        $this->assertDatabaseCount('products', 0);

        $this->post(route('seller.products.store'), $this->validPayload($umkmCategory->id))
            ->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('products', 0);

        $umkmCategory->is_active = false;
        $umkmCategory->save();
        $this->post(route('seller.products.store'), $this->validPayload($umkmCategory->id))
            ->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('products', 0);

        $this->post(route('seller.products.store'), $this->validPayload($pasarCategory->id))
            ->assertRedirect(route('seller.products.index'));
        $this->assertDatabaseCount('products', 1);
    }

    public function test_verified_merchant_can_select_umkm_and_only_active_compatible_categories_are_rendered(): void
    {
        $user = User::factory()->create();
        $seller = $this->createSeller($user);
        $seller->seller_type = SellerType::Merchant;
        $seller->verification_status = SellerVerificationStatus::Verified;
        $seller->save();
        $umkmCategory = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $inactive = $this->createCategory(CategoryMarketplaceScope::All);
        $inactive->name = 'Kategori nonaktif';
        $inactive->is_active = false;
        $inactive->save();

        $this->actingAs($user)
            ->get(route('seller.products.create'))
            ->assertOk()
            ->assertSee('Katalog UMKM')
            ->assertSee($umkmCategory->name)
            ->assertDontSee($inactive->name);

        $this->post(route('seller.products.store'), $this->validPayload($umkmCategory->id, space: ProductListingSpace::Umkm))
            ->assertRedirect(route('seller.products.index'));

        $this->assertSame(ProductListingSpace::Umkm, Product::query()->sole()->listing_space);
    }

    public function test_image_validation_rejects_spoofed_oversized_and_excess_uploads_without_creating_orphans(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->createSeller($user);
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);

        $spoofed = UploadedFile::fake()->createWithContent('bukan-gambar.jpg', '<?php echo "unsafe";');
        $this->actingAs($user)
            ->post(route('seller.products.store'), $this->validPayload($category->id, [$spoofed]))
            ->assertSessionHasErrors('images.0');

        $oversized = UploadedFile::fake()->image('besar.jpg', 800, 600)->size(5121);
        $this->post(route('seller.products.store'), $this->validPayload($category->id, [$oversized]))
            ->assertSessionHasErrors('images.0');

        $tooMany = array_map(
            fn (int $number) => UploadedFile::fake()->image('foto-'.$number.'.jpg', 200, 150),
            range(1, 7),
        );
        $this->post(route('seller.products.store'), $this->validPayload($category->id, $tooMany))
            ->assertSessionHasErrors('images');

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_images', 0);
        Storage::disk('public')->assertDirectoryEmpty('/');
    }

    public function test_storage_failure_rolls_back_database_and_removes_files_already_written(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->createSeller($user);
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $calls = 0;
        $storage = Mockery::mock(ProductImageStorage::class);
        $storage->shouldReceive('store')->twice()->andReturnUsing(function () use (&$calls): string {
            $calls++;
            if ($calls === 1) {
                Storage::disk('public')->put('products/testing/first.webp', 'encoded-image');

                return 'products/testing/first.webp';
            }

            throw new RuntimeException('Simulated storage failure.');
        });
        $this->app->instance(ProductImageStorage::class, $storage);
        $this->actingAs($user)
            ->from(route('seller.products.create'))
            ->post(route('seller.products.store'), $this->validPayload($category->id, [
                UploadedFile::fake()->image('first.jpg', 200, 150),
                UploadedFile::fake()->image('second.jpg', 200, 150),
            ]))
            ->assertRedirect(route('seller.products.create'))
            ->assertSessionHasErrors('images')
            ->assertSessionHasInput('title', 'Kopi Bawean pilihan');

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_images', 0);
        Storage::disk('public')->assertMissing('products/testing/first.webp');
    }

    public function test_product_fields_and_whitelisted_values_are_validated_server_side(): void
    {
        $user = User::factory()->create();
        $this->createSeller($user);
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $payload = $this->validPayload($category->id);
        $payload['title'] = '';
        $payload['description'] = '';
        $payload['price'] = '12.50';
        $payload['condition'] = 'refurbished';
        $payload['stock_quantity'] = '-1';
        $payload['district'] = 'Di luar Bawean';
        $payload['fulfillment_modes'] = ['courier_anywhere'];

        $this->actingAs($user)
            ->post(route('seller.products.store'), $payload)
            ->assertSessionHasErrors([
                'title', 'description', 'price', 'condition', 'stock_quantity', 'district', 'fulfillment_modes.0',
            ]);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_draft_can_be_saved_without_images_and_missing_profile_is_redirected_to_activation(): void
    {
        $user = User::factory()->create();
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);

        $this->actingAs($user)
            ->get(route('seller.products.create'))
            ->assertRedirect(route('seller.profile.create'));
        $this->post(route('seller.products.store'), $this->validPayload($category->id))
            ->assertRedirect(route('seller.profile.create'));
        $this->assertDatabaseCount('products', 0);

        $this->createSeller($user);
        $this->post(route('seller.products.store'), $this->validPayload($category->id))
            ->assertRedirect(route('seller.products.index'));
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('product_images', 0);
    }

    /**
     * @param  array<int, UploadedFile>  $images
     * @return array<string, mixed>
     */
    private function validPayload(
        int $categoryId,
        array $images = [],
        ProductListingSpace $space = ProductListingSpace::Pasar,
    ): array {
        return [
            'listing_space' => $space->value,
            'category_id' => $categoryId,
            'title' => 'Kopi Bawean pilihan',
            'description' => 'Produk lokal dengan informasi kondisi dan pengambilan yang jelas.',
            'price' => 85000,
            'condition' => ProductCondition::New->value,
            'stock_quantity' => 12,
            'unit' => 'bungkus',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'fulfillment_modes' => ['cod', 'pickup'],
            'images' => $images,
        ];
    }
}
