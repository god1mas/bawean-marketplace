<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\Catalog\PublishProductService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ProductPublishingTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    public function test_product_policy_allows_active_owner_and_admin_but_denies_other_or_inactive_users(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $product = $this->createProduct($seller);
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->assertTrue(Gate::forUser($owner)->allows('create', Product::class));
        foreach (['viewManagement', 'update', 'delete', 'archive', 'sell', 'renew', 'publish'] as $ability) {
            $this->assertTrue(Gate::forUser($owner)->allows($ability, $product));
            $this->assertFalse(Gate::forUser($other)->allows($ability, $product));
            $this->assertTrue(Gate::forUser($admin)->allows($ability, $product));
        }

        $owner->status = UserStatus::Suspended;
        $owner->save();
        $this->assertFalse(Gate::forUser($owner)->allows('update', $product));
        $this->assertFalse(Gate::forUser($owner)->allows('publish', $product));

        $admin->status = UserStatus::Blocked;
        $admin->save();
        $this->assertFalse(Gate::forUser($admin)->allows('update', $product));
    }

    public function test_seller_identity_cannot_be_taken_over_by_mass_assignment_or_publish_actor(): void
    {
        $owner = User::factory()->create();
        $ownerSeller = $this->createSeller($owner);
        $other = User::factory()->create();
        $otherSeller = $this->createSeller($other);
        $product = $this->createProduct($ownerSeller);
        $this->createProductImage($product, primary: true);

        $product->fill(['seller_profile_id' => $otherSeller->id]);
        $this->assertSame($ownerSeller->id, $product->seller_profile_id);

        $this->expectException(AuthorizationException::class);
        app(PublishProductService::class)->publish($product, $other);
    }

    public function test_valid_pasar_draft_publishes_active_for_exactly_thirty_days(): void
    {
        $now = CarbonImmutable::parse('2026-09-06 10:15:00', 'Asia/Jakarta');
        $this->travelTo($now);
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));
        $this->createProductImage($product, primary: true);

        $published = app(PublishProductService::class)->publish($product, $owner);

        $this->assertSame(ProductStatus::Active, $published->status);
        $this->assertSame(ProductModerationStatus::None, $published->moderation_status);
        $this->assertSame($now->format('Y-m-d H:i:s'), $published->published_at->format('Y-m-d H:i:s'));
        $this->assertSame($now->addDays(30)->format('Y-m-d H:i:s'), $published->expires_at->format('Y-m-d H:i:s'));
        $this->assertNull($published->renewed_at);
    }

    #[DataProvider('blockedModerationStates')]
    public function test_product_under_moderation_cannot_publish(ProductModerationStatus $moderation): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));
        $this->createProductImage($product, primary: true);
        $product->moderation_status = $moderation;
        $product->save();

        try {
            app(PublishProductService::class)->publish($product, $owner);
            $this->fail('A moderated product was published.');
        } catch (AuthorizationException) {
            $this->assertSame(ProductModerationStatus::Rejected, $moderation);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('moderation_status', $exception->errors());
        }

        $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
        $this->assertNull($product->fresh()->published_at);
    }

    public function test_publish_requires_one_to_six_images_and_exactly_one_primary(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));

        try {
            app(PublishProductService::class)->publish($product, $owner);
            $this->fail('A product without a cover image was published.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('images', $exception->errors());
        }

        $this->createProductImage($product, 'products/testing/one.webp', true, 1);
        $this->createProductImage($product, 'products/testing/two.webp', true, 2);

        try {
            app(PublishProductService::class)->publish($product, $owner);
            $this->fail('A product with multiple cover images was published.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('images', $exception->errors());
        }
    }

    public function test_umkm_publish_requires_verified_merchant_and_has_no_pasar_expiry(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $category = $this->createCategory(CategoryMarketplaceScope::Umkm);

        foreach ([
            [SellerType::Personal, SellerVerificationStatus::Unverified],
            [SellerType::Merchant, SellerVerificationStatus::Pending],
            [SellerType::Merchant, SellerVerificationStatus::Rejected],
        ] as [$type, $verification]) {
            $seller->seller_type = $type;
            $seller->verification_status = $verification;
            $seller->save();
            $product = $this->createProduct($seller, $category, ProductListingSpace::Umkm);
            $this->createProductImage($product, primary: true);

            try {
                app(PublishProductService::class)->publish($product, $owner);
                $this->fail('An ineligible seller published an UMKM product.');
            } catch (AuthorizationException) {
                $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
            }
        }

        $seller->seller_type = SellerType::Merchant;
        $seller->verification_status = SellerVerificationStatus::Verified;
        $seller->save();
        $product = $this->createProduct($seller, $category, ProductListingSpace::Umkm);
        $this->createProductImage($product, primary: true);

        $published = app(PublishProductService::class)->publish($product, $owner);
        $this->assertSame(ProductStatus::Active, $published->status);
        $this->assertNotNull($published->published_at);
        $this->assertNull($published->expires_at);
        $this->assertSame(UserRole::Member, $owner->fresh()->role);
    }

    public static function blockedModerationStates(): array
    {
        return [
            [ProductModerationStatus::PendingReview],
            [ProductModerationStatus::RevisionRequired],
            [ProductModerationStatus::Suspended],
            [ProductModerationStatus::Rejected],
        ];
    }
}
