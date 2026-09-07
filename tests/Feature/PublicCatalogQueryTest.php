<?php

namespace Tests\Feature;

use App\Enums\CatalogSort;
use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\Catalog\PublicCatalogQuery;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class PublicCatalogQueryTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    public function test_only_public_commercial_and_moderation_states_are_returned(): void
    {
        $seller = $this->createSeller();
        $visible = $this->createPublicProduct($seller);

        foreach ([ProductStatus::Draft, ProductStatus::Sold, ProductStatus::Expired, ProductStatus::Archived] as $status) {
            $product = $this->createProduct($seller);
            $product->status = $status;
            $product->published_at = now()->subDay();
            $product->expires_at = now()->addDay();
            $product->save();
        }

        foreach ([
            ProductModerationStatus::PendingReview,
            ProductModerationStatus::RevisionRequired,
            ProductModerationStatus::Suspended,
            ProductModerationStatus::Rejected,
        ] as $moderationStatus) {
            $product = $this->createPublicProduct($seller);
            $product->moderation_status = $moderationStatus;
            $product->save();
        }

        $ids = app(PublicCatalogQuery::class)->build(ProductListingSpace::Pasar)->pluck('id');

        $this->assertSame([$visible->id], $ids->all());
    }

    public function test_pasar_expiry_is_enforced_even_before_the_scheduler_updates_status(): void
    {
        $seller = $this->createSeller();
        $current = $this->createPublicProduct($seller);
        $expired = $this->createPublicProduct($seller);
        $expired->expires_at = now();
        $expired->save();

        $ids = app(PublicCatalogQuery::class)->build(ProductListingSpace::Pasar)->pluck('id');

        $this->assertContains($current->id, $ids);
        $this->assertNotContains($expired->id, $ids);
    }

    public function test_umkm_requires_a_verified_merchant_without_changing_the_user_role(): void
    {
        $verifiedSeller = $this->createVerifiedMerchant();
        $verifiedProduct = $this->createPublicProduct($verifiedSeller, ProductListingSpace::Umkm);
        $unverifiedSeller = $this->createSeller();
        $unverifiedSeller->seller_type = SellerType::Merchant;
        $unverifiedSeller->save();
        $unverifiedProduct = $this->createPublicProduct($unverifiedSeller, ProductListingSpace::Umkm);

        $ids = app(PublicCatalogQuery::class)->build(ProductListingSpace::Umkm)->pluck('id');

        $this->assertContains($verifiedProduct->id, $ids);
        $this->assertNotContains($unverifiedProduct->id, $ids);
        $this->assertSame(UserRole::Member, $verifiedSeller->user->role);
    }

    public function test_inactive_or_wrong_space_categories_do_not_leak_products(): void
    {
        $seller = $this->createSeller();
        $valid = $this->createPublicProduct(
            $seller,
            ProductListingSpace::Pasar,
            CategoryMarketplaceScope::Pasar,
        );
        $wrongSpace = $this->createPublicProduct(
            $seller,
            ProductListingSpace::Pasar,
            CategoryMarketplaceScope::Umkm,
        );
        $inactive = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $inactive->is_active = false;
        $inactive->save();
        $inactiveProduct = $this->createPublicProduct($seller, ProductListingSpace::Pasar, category: $inactive);

        $ids = app(PublicCatalogQuery::class)->build(ProductListingSpace::Pasar)->pluck('id');

        $this->assertContains($valid->id, $ids);
        $this->assertNotContains($wrongSpace->id, $ids);
        $this->assertNotContains($inactiveProduct->id, $ids);
    }

    public function test_inactive_or_deleted_sellers_are_excluded(): void
    {
        $active = $this->createPublicProduct($this->createSeller());
        $suspendedSeller = $this->createSeller(User::factory()->create(['status' => UserStatus::Suspended]));
        $suspended = $this->createPublicProduct($suspendedSeller);
        $deletedSeller = $this->createSeller();
        $deleted = $this->createPublicProduct($deletedSeller);
        $deletedSeller->delete();

        $ids = app(PublicCatalogQuery::class)->build()->pluck('id');

        $this->assertContains($active->id, $ids);
        $this->assertNotContains($suspended->id, $ids);
        $this->assertNotContains($deleted->id, $ids);
    }

    public function test_category_id_slug_and_seller_filters_are_supported(): void
    {
        $firstSeller = $this->createSeller();
        $secondSeller = $this->createSeller();
        $firstCategory = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $secondCategory = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $first = $this->createPublicProduct($firstSeller, category: $firstCategory);
        $this->createPublicProduct($secondSeller, category: $firstCategory);
        $this->createPublicProduct($firstSeller, category: $secondCategory);
        $catalog = app(PublicCatalogQuery::class);

        $this->assertSame(
            [$first->id],
            $catalog->build(ProductListingSpace::Pasar, $firstCategory->id, $firstSeller)->pluck('id')->all(),
        );
        $this->assertSame(
            [$first->id],
            $catalog->build(ProductListingSpace::Pasar, (string) $firstCategory->id, $firstSeller)->pluck('id')->all(),
        );
        $this->assertSame(
            [$first->id],
            $catalog->build(ProductListingSpace::Pasar, $firstCategory->slug, $firstSeller->id)->pluck('id')->all(),
        );
    }

    public function test_space_filter_prevents_cross_space_leakage(): void
    {
        $pasar = $this->createPublicProduct($this->createSeller());
        $umkm = $this->createPublicProduct($this->createVerifiedMerchant(), ProductListingSpace::Umkm);
        $catalog = app(PublicCatalogQuery::class);

        $this->assertSame([$pasar->id], $catalog->build(ProductListingSpace::Pasar)->pluck('id')->all());
        $this->assertSame([$umkm->id], $catalog->build(ProductListingSpace::Umkm)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$pasar->id, $umkm->id], $catalog->build()->pluck('id')->all());
    }

    public function test_sorting_is_whitelisted_and_stable(): void
    {
        $seller = $this->createSeller();
        $oldLow = $this->createPublicProduct($seller, price: 50000, publishedAt: now()->subDays(2));
        $newHigh = $this->createPublicProduct($seller, price: 200000, publishedAt: now());
        $middle = $this->createPublicProduct($seller, price: 100000, publishedAt: now()->subDay());
        $catalog = app(PublicCatalogQuery::class);

        $this->assertSame([$newHigh->id, $middle->id, $oldLow->id], $catalog->build(sort: CatalogSort::Latest)->pluck('id')->all());
        $this->assertSame([$oldLow->id, $middle->id, $newHigh->id], $catalog->build(sort: CatalogSort::PriceAscending)->pluck('id')->all());
        $this->assertSame([$newHigh->id, $middle->id, $oldLow->id], $catalog->build(sort: CatalogSort::PriceDescending)->pluck('id')->all());
        $this->assertSame(
            [$newHigh->id, $middle->id, $oldLow->id],
            $catalog->build(sort: 'price desc; drop table products')->pluck('id')->all(),
        );
    }

    public function test_pagination_is_bounded_and_preserves_the_query_string(): void
    {
        $seller = $this->createSeller();
        foreach (range(1, 3) as $day) {
            $this->createPublicProduct($seller, publishedAt: now()->subDays($day));
        }
        request()->query->replace(['space' => 'pasar', 'sort' => 'latest']);

        $page = app(PublicCatalogQuery::class)->paginate(
            space: ProductListingSpace::Pasar,
            perPage: 2,
        );

        $this->assertCount(2, $page->items());
        $this->assertSame(3, $page->total());
        $this->assertStringContainsString('space=pasar', $page->url(2));
        $this->assertStringContainsString('sort=latest', $page->url(2));
    }

    public function test_card_query_eager_loads_only_public_safe_data_without_n_plus_one(): void
    {
        $seller = $this->createVerifiedMerchant();
        $product = $this->createPublicProduct($seller, ProductListingSpace::Umkm);
        $this->createProductImage($product, primary: true);
        DB::flushQueryLog();
        DB::enableQueryLog();

        $result = app(PublicCatalogQuery::class)->build(ProductListingSpace::Umkm)->get();
        $queriesAfterLoad = count(DB::getQueryLog());
        $loaded = $result->firstOrFail();
        $loaded->sellerProfile->display_name;
        $loaded->category->name;
        $loaded->primaryImage?->path;

        $this->assertSame($queriesAfterLoad, count(DB::getQueryLog()));
        $this->assertLessThanOrEqual(4, $queriesAfterLoad);
        $this->assertSame([
            'id',
            'seller_profile_id',
            'category_id',
            'listing_space',
            'title',
            'slug',
            'price',
            'condition',
            'district',
            'village',
            'published_at',
        ], array_keys($loaded->getAttributes()));
        $this->assertArrayNotHasKey('user_id', $loaded->sellerProfile->getAttributes());
        $this->assertArrayNotHasKey('address_text', $loaded->sellerProfile->getAttributes());
        $this->assertArrayNotHasKey('verified_by', $loaded->sellerProfile->getAttributes());
        $this->assertArrayNotHasKey('seller_policy_version', $loaded->sellerProfile->getAttributes());
        $this->assertFalse($loaded->sellerProfile->relationLoaded('user'));
        $this->assertFalse($loaded->relationLoaded('images'));
    }

    public function test_public_detail_eager_loads_ordered_images_and_safe_relations_without_n_plus_one(): void
    {
        $seller = $this->createVerifiedMerchant();
        $product = $this->createPublicProduct($seller, ProductListingSpace::Umkm);
        $this->createProductImage($product, path: 'products/testing/second.webp', sortOrder: 2);
        $this->createProductImage($product, path: 'products/testing/first.webp', primary: true, sortOrder: 1);
        DB::flushQueryLog();
        DB::enableQueryLog();

        $loaded = app(PublicCatalogQuery::class)->findProductBySlug($product->slug);
        $queriesAfterLoad = count(DB::getQueryLog());
        $loaded->sellerProfile->display_name;
        $loaded->category->name;
        $paths = $loaded->images->pluck('path')->all();

        $this->assertSame($queriesAfterLoad, count(DB::getQueryLog()));
        $this->assertLessThanOrEqual(4, $queriesAfterLoad);
        $this->assertSame([
            'products/testing/first.webp',
            'products/testing/second.webp',
        ], $paths);
        $this->assertArrayNotHasKey('address_text', $loaded->sellerProfile->getAttributes());
        $this->assertArrayNotHasKey('seller_policy_version', $loaded->sellerProfile->getAttributes());
        $this->assertFalse($loaded->sellerProfile->relationLoaded('user'));
    }

    public function test_public_seller_and_product_page_queries_remain_eager_and_public_safe(): void
    {
        $seller = $this->createSeller();
        $this->createPublicProduct($seller);
        DB::flushQueryLog();
        DB::enableQueryLog();

        $loadedSeller = app(PublicCatalogQuery::class)->findSellerBySlug($seller->slug);
        $products = app(PublicCatalogQuery::class)->paginate(seller: $loadedSeller);
        $queriesAfterLoad = count(DB::getQueryLog());
        $products->each(function (Product $product): void {
            $product->sellerProfile->display_name;
            $product->category->name;
            $product->primaryImage?->path;
        });

        $this->assertSame($queriesAfterLoad, count(DB::getQueryLog()));
        $this->assertLessThanOrEqual(6, $queriesAfterLoad);
        $this->assertSame([
            'id',
            'display_name',
            'slug',
            'seller_type',
            'bio',
            'district',
            'village',
            'verification_status',
            'rating_average',
            'rating_count',
        ], array_keys($loadedSeller->getAttributes()));
        $this->assertFalse($loadedSeller->relationLoaded('user'));
    }

    private function createVerifiedMerchant(): SellerProfile
    {
        $seller = $this->createSeller();
        $seller->seller_type = SellerType::Merchant;
        $seller->verification_status = SellerVerificationStatus::Verified;
        $seller->save();

        return $seller;
    }

    private function createPublicProduct(
        SellerProfile $seller,
        ProductListingSpace $space = ProductListingSpace::Pasar,
        CategoryMarketplaceScope $categoryScope = CategoryMarketplaceScope::All,
        ?Category $category = null,
        int $price = 125000,
        ?Carbon $publishedAt = null,
    ): Product {
        $product = $this->createProduct(
            $seller,
            $category ?? $this->createCategory($categoryScope),
            $space,
        );
        $product->price = $price;
        $product->status = ProductStatus::Active;
        $product->moderation_status = ProductModerationStatus::None;
        $product->published_at = $publishedAt ?? now();
        $product->expires_at = $space === ProductListingSpace::Pasar ? now()->addDays(30) : null;
        $product->save();

        return $product;
    }
}
