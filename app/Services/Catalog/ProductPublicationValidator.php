<?php

namespace App\Services\Catalog;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Services\Merchant\MerchantPublishingService;
use Illuminate\Validation\ValidationException;

class ProductPublicationValidator
{
    public function __construct(private MerchantPublishingService $merchantPublishing) {}

    public function validate(Product $product): void
    {
        $product->loadMissing(['sellerProfile.user', 'category']);

        $seller = $product->sellerProfile;
        if ($seller === null || $seller->trashed() || $seller->user === null
            || $seller->user->trashed() || $seller->user->status !== UserStatus::Active) {
            throw ValidationException::withMessages(['seller' => 'Profil penjual belum dapat menerbitkan listing.']);
        }

        if ($product->listing_space === ProductListingSpace::Umkm) {
            $this->merchantPublishing->ensureEligible($seller);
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
