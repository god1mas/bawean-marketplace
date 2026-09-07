<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ProductUpdateTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    public function test_owner_can_edit_allowed_fields_but_cannot_move_or_inject_system_state(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner), $category = $this->createCategory(CategoryMarketplaceScope::Pasar));
        $this->createProductImage($product, primary: true);

        $this->actingAs($owner)->get(route('seller.products.edit', $product))
            ->assertOk()
            ->assertSee('Edit produk')
            ->assertSee('Ruang pasar tidak dapat dipindahkan')
            ->assertSee('Perubahan disimpan pada listing ini')
            ->assertSee('Foto utama saat ini', false);

        $payload = $this->payload($category->id, ['title' => 'Judul yang diperbarui']);
        $this->put(route('seller.products.update', $product), $payload)
            ->assertRedirect(route('seller.products.edit', $product));
        $this->assertSame('Judul yang diperbarui', $product->fresh()->title);

        $this->put(route('seller.products.update', $product), $payload + [
            'listing_space' => ProductListingSpace::Umkm->value,
            'status' => ProductStatus::Active->value,
            'moderation_status' => ProductModerationStatus::Suspended->value,
            'seller_profile_id' => $this->createSeller()->id,
            'published_at' => now()->toDateTimeString(),
            'expires_at' => now()->addYear()->toDateTimeString(),
            'renewed_at' => now()->toDateTimeString(),
            'is_featured' => true,
            'view_count' => 999,
        ])->assertSessionHasErrors([
            'listing_space', 'status', 'moderation_status', 'seller_profile_id', 'published_at',
            'expires_at', 'renewed_at', 'is_featured', 'view_count',
        ]);

        $fresh = $product->fresh();
        $this->assertSame(ProductListingSpace::Pasar, $fresh->listing_space);
        $this->assertSame(ProductStatus::Draft, $fresh->status);
        $this->assertSame(ProductModerationStatus::None, $fresh->moderation_status);
    }

    public function test_non_owner_cannot_view_or_update_and_incompatible_category_is_rejected(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));
        $other = User::factory()->create();
        $this->createSeller($other);

        $this->actingAs($other)->get(route('seller.products.edit', $product))->assertForbidden();
        $this->put(route('seller.products.update', $product), $this->payload($product->category_id))->assertForbidden();

        $umkmCategory = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $this->actingAs($owner)->put(route('seller.products.update', $product), $this->payload($umkmCategory->id))
            ->assertSessionHasErrors('category_id');
        $this->assertSame($product->category_id, $product->fresh()->category_id);
    }

    public function test_owner_can_add_remove_and_choose_primary_image_without_orphans(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));
        $first = $this->createProductImage($product, 'products/testing/first.webp', true, 0);
        $second = $this->createProductImage($product, 'products/testing/second.webp', false, 1);
        Storage::disk('public')->put($first->path, 'first');
        Storage::disk('public')->put($second->path, 'second');

        $payload = $this->payload($product->category_id, [
            'remove_images' => [$first->id],
            'primary_image_id' => $second->id,
            'images' => [UploadedFile::fake()->image('new.jpg', 800, 600)],
        ]);
        $this->actingAs($owner)->put(route('seller.products.update', $product), $payload)->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('product_images', ['id' => $first->id]);
        Storage::disk('public')->assertMissing($first->path);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertSame(2, $product->images()->count());
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
    }

    public function test_image_ids_are_scoped_to_product_and_active_product_keeps_a_cover(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $product = $this->createProduct($seller);
        $cover = $this->createProductImage($product, primary: true);
        $foreign = $this->createProductImage($this->createProduct($seller), 'products/testing/foreign.webp', true);

        $this->actingAs($owner)->put(route('seller.products.update', $product), $this->payload($product->category_id, [
            'remove_images' => [$foreign->id],
        ]))->assertSessionHasErrors('remove_images');

        $product->status = ProductStatus::Active;
        $product->published_at = now();
        $product->expires_at = now()->addDays(30);
        $product->save();
        $this->put(route('seller.products.update', $product), $this->payload($product->category_id, [
            'remove_images' => [$cover->id],
        ]))->assertSessionHasErrors('images');
        $this->assertDatabaseHas('product_images', ['id' => $cover->id]);
    }

    /** @param array<string, mixed> $overrides */
    private function payload(int $categoryId, array $overrides = []): array
    {
        return array_replace([
            'category_id' => $categoryId,
            'title' => 'Produk yang diperbarui',
            'description' => 'Deskripsi produk yang diperbarui dengan informasi lengkap.',
            'price' => 175000,
            'condition' => ProductCondition::New->value,
            'stock_quantity' => 5,
            'unit' => 'buah',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'fulfillment_modes' => ['cod'],
        ], $overrides);
    }
}
