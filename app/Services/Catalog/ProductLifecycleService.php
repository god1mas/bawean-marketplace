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

class ProductLifecycleService
{
    public function __construct(
        private ProductPublicationValidator $validator,
        private RenewPasarListingService $renewal,
    ) {}

    public function markOutOfStock(Product $product, User $actor): Product
    {
        return $this->transition($product, $actor, 'update', ProductStatus::OutOfStock, [ProductStatus::Active]);
    }

    public function reactivate(Product $product, User $actor): Product
    {
        return DB::transaction(function () use ($product, $actor): Product {
            $product = $this->lockedAuthorized($product, $actor, 'reactivate');
            if ($product->status === ProductStatus::Active) {
                return $product;
            }
            if ($product->status !== ProductStatus::OutOfStock) {
                $this->invalidTransition();
            }
            if ($product->moderation_status !== ProductModerationStatus::None) {
                throw ValidationException::withMessages(['moderation_status' => 'Produk belum dapat diaktifkan kembali.']);
            }
            if ($product->listing_space === ProductListingSpace::Pasar
                && ($product->expires_at === null || $product->expires_at->isPast())) {
                throw ValidationException::withMessages(['status' => 'Masa aktif listing telah berakhir.']);
            }

            $this->validator->validate($product);
            $product->status = ProductStatus::Active;
            $product->save();

            return $product->refresh();
        });
    }

    public function markSold(Product $product, User $actor): Product
    {
        return $this->transition(
            $product,
            $actor,
            'sell',
            ProductStatus::Sold,
            [ProductStatus::Active, ProductStatus::OutOfStock],
        );
    }

    public function archive(Product $product, User $actor): Product
    {
        return $this->transition(
            $product,
            $actor,
            'archive',
            ProductStatus::Archived,
            [
                ProductStatus::Draft,
                ProductStatus::Active,
                ProductStatus::OutOfStock,
                ProductStatus::Sold,
                ProductStatus::Expired,
            ],
        );
    }

    /** @return array<int, string> */
    public function availableActions(Product $product): array
    {
        $actions = $product->moderation_status === ProductModerationStatus::Rejected ? [] : ['edit'];

        if ($product->moderation_status !== ProductModerationStatus::None) {
            if ($product->moderation_status === ProductModerationStatus::RevisionRequired
                && $product->sellerProfile()->where('operational_status', SellerOperationalStatus::Active)->exists()) {
                $actions[] = 'resubmit';
            }

            return $actions;
        }

        if ($product->status === ProductStatus::Draft) {
            $actions[] = 'publish';
        }
        if ($product->status === ProductStatus::Active) {
            $actions = [...$actions, 'out_of_stock', 'sold', 'archive'];
            if ($this->renewal->canRenew($product)) {
                $actions[] = 'renew';
            }
        }
        if ($product->status === ProductStatus::OutOfStock) {
            if ($product->listing_space !== ProductListingSpace::Pasar
                || ($product->expires_at !== null && $product->expires_at->isFuture())) {
                $actions[] = 'reactivate';
            }
            $actions = [...$actions, 'sold', 'archive'];
        }
        if (in_array($product->status, [ProductStatus::Draft, ProductStatus::Sold, ProductStatus::Expired], true)) {
            $actions[] = 'archive';
        }
        if ($product->status === ProductStatus::Expired && $this->renewal->canRenew($product)) {
            $actions[] = 'renew';
        }

        if ($product->sellerProfile()->where('operational_status', SellerOperationalStatus::Suspended)->exists()) {
            $actions = array_values(array_diff($actions, ['publish', 'reactivate', 'renew']));
        }

        return array_values(array_unique($actions));
    }

    /**
     * @param  array<int, ProductStatus>  $allowedFrom
     */
    private function transition(
        Product $product,
        User $actor,
        string $ability,
        ProductStatus $target,
        array $allowedFrom,
    ): Product {
        return DB::transaction(function () use ($product, $actor, $ability, $target, $allowedFrom): Product {
            $product = $this->lockedAuthorized($product, $actor, $ability);
            if ($product->status === $target) {
                return $product;
            }
            if (! in_array($product->status, $allowedFrom, true)) {
                $this->invalidTransition();
            }

            $product->status = $target;
            $product->save();

            return $product->refresh();
        });
    }

    private function lockedAuthorized(Product $product, User $actor, string $ability): Product
    {
        $product = Product::query()->lockForUpdate()->findOrFail($product->id);
        Gate::forUser($actor)->authorize($ability, $product);

        return $product;
    }

    private function invalidTransition(): never
    {
        throw ValidationException::withMessages(['status' => 'Perubahan status produk tidak diizinkan.']);
    }
}
