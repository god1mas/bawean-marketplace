<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ProductLifecycleManagementTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    public function test_owner_can_publish_and_repeat_publish_without_changing_publication_dates(): void
    {
        $this->travelTo('2026-09-07 10:00:00');
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));
        $this->createProductImage($product, primary: true);

        $this->actingAs($owner)->post(route('seller.products.publish', $product))->assertRedirect();
        $published = $product->fresh();
        $this->assertSame(ProductStatus::Active, $published->status);
        $this->assertSame('2026-10-07 10:00:00', $published->expires_at->format('Y-m-d H:i:s'));
        $publishedAt = $published->published_at->format('Y-m-d H:i:s');

        $this->travel(1)->day();
        $this->post(route('seller.products.publish', $product))->assertRedirect();
        $this->assertSame($publishedAt, $product->fresh()->published_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-07 10:00:00', $product->fresh()->expires_at->format('Y-m-d H:i:s'));
    }

    public function test_invalid_or_unauthorized_publish_is_denied(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));
        $other = User::factory()->create();
        $this->createSeller($other);

        $this->actingAs($other)->post(route('seller.products.publish', $product))->assertForbidden();
        $this->actingAs($owner)->post(route('seller.products.publish', $product))->assertSessionHasErrors('images');
        $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
    }

    public function test_verified_merchant_can_publish_umkm_but_unverified_seller_cannot(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $category = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $product = $this->createProduct($seller, $category, ProductListingSpace::Umkm);
        $this->createProductImage($product, primary: true);

        $this->actingAs($owner)->post(route('seller.products.publish', $product))->assertForbidden();
        $seller->seller_type = SellerType::Merchant;
        $seller->verification_status = SellerVerificationStatus::Verified;
        $seller->save();
        $this->post(route('seller.products.publish', $product))->assertRedirect();
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertNull($product->fresh()->expires_at);
    }

    public function test_commercial_lifecycle_routes_enforce_the_transition_map(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));
        $this->createProductImage($product, primary: true);
        $this->actingAs($owner)->post(route('seller.products.publish', $product));

        $this->post(route('seller.products.out-of-stock', $product))->assertRedirect();
        $this->assertSame(ProductStatus::OutOfStock, $product->fresh()->status);
        $this->post(route('seller.products.reactivate', $product))->assertRedirect();
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->post(route('seller.products.sold', $product))->assertRedirect();
        $this->assertSame(ProductStatus::Sold, $product->fresh()->status);
        $this->post(route('seller.products.reactivate', $product))->assertSessionHasErrors('status');
        $this->post(route('seller.products.archive', $product))->assertRedirect();
        $this->assertSame(ProductStatus::Archived, $product->fresh()->status);
        $this->post(route('seller.products.publish', $product))->assertSessionHasErrors('status');
    }

    public function test_moderation_state_blocks_publish_reactivation_and_renewal(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));
        $this->createProductImage($product, primary: true);
        $product->moderation_status = ProductModerationStatus::Suspended;
        $product->save();

        $this->actingAs($owner)->post(route('seller.products.publish', $product))->assertSessionHasErrors('moderation_status');
        $product->status = ProductStatus::OutOfStock;
        $product->expires_at = now()->addDay();
        $product->save();
        $this->post(route('seller.products.reactivate', $product))->assertSessionHasErrors('moderation_status');
        $product->status = ProductStatus::Expired;
        $product->save();
        $this->post(route('seller.products.renew', $product))->assertSessionHasErrors('status');
    }
}
