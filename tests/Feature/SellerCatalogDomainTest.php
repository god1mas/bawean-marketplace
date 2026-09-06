<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SellerCatalogDomainTest extends TestCase
{
    use DatabaseMigrations;

    public function test_seller_profile_relationships_defaults_and_enum_casts(): void
    {
        $user = User::factory()->create();
        $profile = $this->createSellerProfile($user);

        $this->assertTrue($user->fresh()->sellerProfile->is($profile));
        $this->assertTrue($profile->user->is($user));
        $this->assertSame(SellerType::Personal, $profile->seller_type);
        $this->assertSame(SellerVerificationStatus::Unverified, $profile->verification_status);
        $this->assertSame('0.00', $profile->rating_average);
        $this->assertSame(0, $profile->rating_count);

        $profile->seller_type = SellerType::Merchant;
        $profile->verification_status = SellerVerificationStatus::Verified;
        $profile->verified_at = '2026-09-06 12:00:00';
        $profile->save();

        $profile->refresh();
        $this->assertSame(SellerType::Merchant, $profile->seller_type);
        $this->assertSame(SellerVerificationStatus::Verified, $profile->verification_status);
        $this->assertInstanceOf(CarbonInterface::class, $profile->verified_at);
    }

    public function test_one_seller_profile_per_user_is_enforced_by_database(): void
    {
        $user = User::factory()->create();
        $this->createSellerProfile($user, 'profil-satu');

        try {
            $this->createSellerProfile($user, 'profil-dua');
            $this->fail('A second seller profile was accepted for one user.');
        } catch (QueryException $exception) {
            $this->assertSame(1062, $exception->errorInfo[1]);
        }
    }

    public function test_seller_system_fields_are_not_mass_assignable_and_soft_delete_works(): void
    {
        $user = User::factory()->create();
        $profile = $this->createSellerProfile($user);

        $profile->update([
            'display_name' => 'Nama publik baru',
            'seller_type' => SellerType::Merchant,
            'verification_status' => SellerVerificationStatus::Verified,
            'verified_by' => $user->id,
            'verified_at' => now(),
            'rating_average' => 5,
            'rating_count' => 99,
            'last_active_at' => now(),
            'seller_policy_accepted_at' => '2020-01-01 00:00:00',
            'seller_policy_version' => 'client-version',
        ]);
        $profile->refresh();

        $this->assertSame('Nama publik baru', $profile->display_name);
        $this->assertSame(SellerType::Personal, $profile->seller_type);
        $this->assertSame(SellerVerificationStatus::Unverified, $profile->verification_status);
        $this->assertNull($profile->verified_by);
        $this->assertNull($profile->verified_at);
        $this->assertSame('0.00', $profile->rating_average);
        $this->assertSame(0, $profile->rating_count);
        $this->assertNull($profile->last_active_at);
        $this->assertNull($profile->seller_policy_accepted_at);
        $this->assertNull($profile->seller_policy_version);

        $profile->delete();
        $this->assertSoftDeleted($profile);
        $this->assertNull(SellerProfile::find($profile->id));
    }

    public function test_category_defaults_enum_hierarchy_and_unique_slug(): void
    {
        $parent = Category::create(['name' => 'Kuliner', 'slug' => 'kuliner']);
        $child = Category::create([
            'parent_id' => $parent->id,
            'name' => 'Makanan',
            'slug' => 'makanan',
            'marketplace_scope' => CategoryMarketplaceScope::Umkm,
        ]);

        $this->assertSame(CategoryMarketplaceScope::All, $parent->marketplace_scope);
        $this->assertTrue($parent->is_active);
        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->children->contains($child));
        $this->assertSame(CategoryMarketplaceScope::Umkm, $child->marketplace_scope);

        $this->expectException(QueryException::class);
        Category::create(['name' => 'Duplikat', 'slug' => 'kuliner']);
    }

    public function test_product_relationships_defaults_casts_and_integer_price(): void
    {
        $profile = $this->createSellerProfile(User::factory()->create());
        $category = Category::create(['name' => 'Hasil Laut', 'slug' => 'hasil-laut']);
        $product = $this->createProduct($profile, $category);

        $this->assertTrue($product->sellerProfile->is($profile));
        $this->assertTrue($product->category->is($category));
        $this->assertTrue($profile->products->contains($product));
        $this->assertTrue($category->products->contains($product));
        $this->assertSame(ProductListingSpace::Pasar, $product->listing_space);
        $this->assertSame(ProductCondition::Used, $product->condition);
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame(ProductModerationStatus::None, $product->moderation_status);
        $this->assertSame(275000, $product->price);
        $this->assertIsInt($product->price);
        $this->assertSame(['cod', 'pickup'], $product->fulfillment_modes);
        $this->assertNull($product->stock_quantity);
        $this->assertNull($product->unit);
        $this->assertNull($product->published_at);
        $this->assertNull($product->expires_at);
        $this->assertNull($product->renewed_at);
    }

    public function test_product_lifecycle_and_moderation_states_round_trip_separately(): void
    {
        $profile = $this->createSellerProfile(User::factory()->create());
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $product = $this->createProduct($profile, $category);

        $product->status = ProductStatus::Expired;
        $product->moderation_status = ProductModerationStatus::RevisionRequired;
        $product->expires_at = '2026-10-06 12:00:00';
        $product->renewed_at = '2026-09-06 12:00:00';
        $product->save();
        $product->refresh();

        $this->assertSame(ProductStatus::Expired, $product->status);
        $this->assertSame(ProductModerationStatus::RevisionRequired, $product->moderation_status);
        $this->assertInstanceOf(CarbonInterface::class, $product->expires_at);
        $this->assertInstanceOf(CarbonInterface::class, $product->renewed_at);
        $this->assertSame(
            ['draft', 'active', 'out_of_stock', 'sold', 'expired', 'archived'],
            array_column(ProductStatus::cases(), 'value'),
        );
        $this->assertSame(
            ['none', 'pending_review', 'revision_required', 'suspended', 'rejected'],
            array_column(ProductModerationStatus::cases(), 'value'),
        );
    }

    public function test_product_system_fields_are_not_mass_assignable_and_soft_delete_works(): void
    {
        $profile = $this->createSellerProfile(User::factory()->create());
        $category = Category::create(['name' => 'Kerajinan', 'slug' => 'kerajinan']);
        $product = $this->createProduct($profile, $category);

        $product->update([
            'title' => 'Judul baru',
            'seller_profile_id' => 999999,
            'slug' => 'slug-injeksi',
            'status' => ProductStatus::Active,
            'moderation_status' => ProductModerationStatus::Rejected,
            'published_at' => now(),
            'expires_at' => now(),
            'renewed_at' => now(),
            'is_featured' => true,
            'view_count' => 1000,
        ]);
        $product->refresh();

        $this->assertSame('Judul baru', $product->title);
        $this->assertTrue($product->sellerProfile->is($profile));
        $this->assertSame('radio-bekas', $product->slug);
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame(ProductModerationStatus::None, $product->moderation_status);
        $this->assertNull($product->published_at);
        $this->assertNull($product->expires_at);
        $this->assertNull($product->renewed_at);
        $this->assertFalse($product->is_featured);
        $this->assertSame(0, $product->view_count);

        $product->delete();
        $this->assertSoftDeleted($product);
        $this->assertNull(Product::find($product->id));
    }

    public function test_schema_types_indexes_and_foreign_key_rules_match_database_design(): void
    {
        foreach (['seller_profiles', 'categories', 'products'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }

        $sellerColumns = collect(DB::select(
            'SELECT COLUMN_NAME AS name, DATA_TYPE AS type, CHARACTER_MAXIMUM_LENGTH AS length, IS_NULLABLE AS nullable FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['seller_profiles'],
        ))->keyBy('name');
        $this->assertSame('timestamp', $sellerColumns['seller_policy_accepted_at']->type);
        $this->assertSame('YES', $sellerColumns['seller_policy_accepted_at']->nullable);
        $this->assertSame('varchar', $sellerColumns['seller_policy_version']->type);
        $this->assertSame(50, (int) $sellerColumns['seller_policy_version']->length);
        $this->assertSame('YES', $sellerColumns['seller_policy_version']->nullable);

        $columns = collect(DB::select(
            'SELECT COLUMN_NAME AS name, DATA_TYPE AS type, COLUMN_TYPE AS column_type FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['products'],
        ))->keyBy('name');

        $this->assertSame('bigint', $columns['price']->type);
        $this->assertSame('bigint unsigned', $columns['price']->column_type);
        foreach (['listing_space', 'condition', 'status', 'moderation_status'] as $column) {
            $this->assertSame('varchar', $columns[$column]->type);
            $this->assertStringNotContainsString('enum', $columns[$column]->column_type);
        }

        $this->assertTrue(Schema::hasIndex('seller_profiles', ['user_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('seller_profiles', ['slug'], 'unique'));
        $this->assertTrue(Schema::hasIndex('seller_profiles', ['verification_status', 'district']));
        $this->assertTrue(Schema::hasIndex('categories', ['slug'], 'unique'));
        $this->assertTrue(Schema::hasIndex('categories', ['parent_id', 'is_active', 'sort_order']));
        $this->assertTrue(Schema::hasIndex('products', ['slug'], 'unique'));
        $this->assertTrue(Schema::hasIndex('products', ['status', 'listing_space', 'category_id']));
        $this->assertTrue(Schema::hasIndex('products', ['moderation_status']));
        $this->assertTrue(Schema::hasIndex('products', ['district', 'village']));
        $this->assertTrue(Schema::hasIndex('products', ['price']));
        $this->assertTrue(Schema::hasIndex('products', ['expires_at']));

        $rules = collect(DB::select(
            'SELECT TABLE_NAME AS table_name, CONSTRAINT_NAME AS constraint_name, DELETE_RULE AS delete_rule FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?)',
            ['seller_profiles', 'categories', 'products'],
        ))->keyBy(fn (object $rule) => $rule->table_name.'.'.$rule->constraint_name);

        $this->assertSame('RESTRICT', $rules['seller_profiles.seller_profiles_user_id_foreign']->delete_rule);
        $this->assertSame('SET NULL', $rules['seller_profiles.seller_profiles_verified_by_foreign']->delete_rule);
        $this->assertSame('RESTRICT', $rules['categories.categories_parent_id_foreign']->delete_rule);
        $this->assertSame('RESTRICT', $rules['products.products_seller_profile_id_foreign']->delete_rule);
        $this->assertSame('RESTRICT', $rules['products.products_category_id_foreign']->delete_rule);
    }

    private function createSellerProfile(User $user, string $slug = 'toko-bawean'): SellerProfile
    {
        $profile = $user->sellerProfile()->make([
            'display_name' => 'Toko Bawean',
            'whatsapp_number' => '+6281234567890',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
        ]);
        $profile->slug = $slug;
        $profile->save();

        return $profile;
    }

    private function createProduct(SellerProfile $profile, Category $category): Product
    {
        $product = $profile->products()->make([
            'category_id' => $category->id,
            'listing_space' => ProductListingSpace::Pasar,
            'title' => 'Radio bekas',
            'description' => 'Radio bekas yang masih berfungsi dengan baik.',
            'price' => 275000,
            'condition' => ProductCondition::Used,
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'fulfillment_modes' => ['cod', 'pickup'],
        ]);
        $product->slug = 'radio-bekas';
        $product->save();

        return $product;
    }
}
