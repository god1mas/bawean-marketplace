<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class CategorySeederTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_canonical_categories_are_seeded_idempotently(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseCount('categories', 11);
        $this->assertSame(
            ['kuliner', 'oleh-oleh', 'kerajinan', 'hasil-laut', 'pertanian', 'jasa', 'elektronik', 'kendaraan', 'rumah-tangga', 'fashion', 'lainnya'],
            Category::query()->orderBy('sort_order')->pluck('slug')->all(),
        );
        $this->assertSame(
            [CategoryMarketplaceScope::All->value],
            Category::query()->distinct()->pluck('marketplace_scope')->map->value->all(),
        );
        $this->assertSame(11, Category::query()->where('is_active', true)->count());
    }

    public function test_seller_form_only_lists_active_categories_for_an_allowed_space(): void
    {
        $this->seed(CategorySeeder::class);
        Category::query()->where('slug', 'fashion')->update(['is_active' => false]);
        $umkmOnly = Category::query()->create([
            'name' => 'Khusus UMKM',
            'slug' => 'khusus-umkm',
            'marketplace_scope' => CategoryMarketplaceScope::Umkm,
        ]);

        $personal = $this->createSeller(User::factory()->create());
        $personalResponse = $this->actingAs($personal->user)->get(route('seller.products.create'));
        $personalResponse->assertOk()
            ->assertSee('Kuliner')
            ->assertDontSee('Fashion')
            ->assertDontSee($umkmOnly->name);

        $merchant = $this->createSeller(User::factory()->create());
        $merchant->forceFill([
            'seller_type' => SellerType::Merchant,
            'verification_status' => SellerVerificationStatus::Verified,
        ])->save();
        $this->actingAs($merchant->user)->get(route('seller.products.create'))
            ->assertOk()
            ->assertSee($umkmOnly->name);
    }
}
