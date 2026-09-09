<?php

namespace App\Services\Catalog;

use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerOperationalStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RenewPasarListingService
{
    public function __construct(private ProductPublicationValidator $validator) {}

    public function renew(Product $product, User $actor): Product
    {
        return DB::transaction(function () use ($product, $actor): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            Gate::forUser($actor)->authorize('renew', $product);

            if (! $this->canRenew($product)) {
                throw ValidationException::withMessages(['status' => 'Listing belum dapat diperpanjang.']);
            }

            $this->validator->validate($product);
            $renewedAt = now();
            $product->status = ProductStatus::Active;
            $product->renewed_at = $renewedAt;
            $product->expires_at = $renewedAt->copy()->addDays(30);
            $product->save();

            return $product->refresh();
        });
    }

    public function canRenew(Product $product): bool
    {
        if ($product->sellerProfile()->where('operational_status', SellerOperationalStatus::Suspended)->exists()
            || $product->listing_space !== ProductListingSpace::Pasar
            || $product->moderation_status !== ProductModerationStatus::None
            || in_array($product->status, [ProductStatus::Sold, ProductStatus::Archived], true)) {
            return false;
        }

        if ($product->status === ProductStatus::Expired) {
            return true;
        }

        return $product->status === ProductStatus::Active
            && $product->expires_at !== null
            && $product->expires_at->lte(now()->addDays(3));
    }
}
