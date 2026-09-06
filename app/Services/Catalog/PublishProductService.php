<?php

namespace App\Services\Catalog;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\Merchant\MerchantPublishingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PublishProductService
{
    public function __construct(private MerchantPublishingService $merchantPublishing) {}

    public function publish(Product $product, User $actor): Product
    {
        return DB::transaction(function () use ($product, $actor): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            Gate::forUser($actor)->authorize('publish', $product);
            $product->load(['sellerProfile.user', 'category']);

            $this->validatePublishable($product);

            if ($product->listing_space === ProductListingSpace::Umkm) {
                $this->merchantPublishing->ensureEligible($product->sellerProfile);
            }

            $publishedAt = now();
            $product->status = ProductStatus::Active;
            $product->published_at = $publishedAt;
            $product->expires_at = $product->listing_space === ProductListingSpace::Pasar
                ? $publishedAt->copy()->addDays(30)
                : null;
            $product->save();

            return $product->refresh();
        });
    }

    private function validatePublishable(Product $product): void
    {
        if ($product->status !== ProductStatus::Draft) {
            throw ValidationException::withMessages(['status' => 'Hanya draft yang dapat diterbitkan.']);
        }

        if ($product->moderation_status !== ProductModerationStatus::None) {
            throw ValidationException::withMessages(['moderation_status' => 'Listing belum dapat diterbitkan.']);
        }

        $seller = $product->sellerProfile;
        if ($seller === null || $seller->trashed() || $seller->user === null
            || $seller->user->trashed() || $seller->user->status !== UserStatus::Active) {
            throw ValidationException::withMessages(['seller' => 'Profil penjual belum dapat menerbitkan listing.']);
        }

        $category = $product->category;
        $scopeMatches = $category !== null && ($category->marketplace_scope === CategoryMarketplaceScope::All
            || $category->marketplace_scope->value === $product->listing_space->value);
        if ($category === null || ! $category->is_active || ! $scopeMatches) {
            throw ValidationException::withMessages(['category_id' => 'Kategori tidak tersedia untuk ruang pasar ini.']);
        }

        if ($product->price <= 0 || ! is_array($product->fulfillment_modes) || $product->fulfillment_modes === []) {
            throw ValidationException::withMessages(['product' => 'Data listing belum lengkap.']);
        }

        $imageCount = $product->images()->count();
        $primaryCount = $product->images()->where('is_primary', true)->count();
        if ($imageCount < 1 || $imageCount > 6 || $primaryCount !== 1) {
            throw ValidationException::withMessages(['images' => 'Listing memerlukan 1–6 foto dan tepat satu foto utama.']);
        }
    }
}
