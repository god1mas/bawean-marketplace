<?php

namespace App\Services\Catalog;

use App\Enums\CatalogSort;
use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PublicCatalogQuery
{
    private const DEFAULT_PAGE_SIZE = 12;

    private const MAX_PAGE_SIZE = 48;

    /**
     * Build a public-safe product-card query.
     *
     * @return Builder<Product>
     */
    public function build(
        ?ProductListingSpace $space = null,
        int|string|null $category = null,
        SellerProfile|int|null $seller = null,
        CatalogSort|string|null $sort = null,
    ): Builder {
        $query = Product::query()
            ->select([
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
            ])
            ->where('status', ProductStatus::Active)
            ->where('moderation_status', ProductModerationStatus::None)
            ->whereHas('sellerProfile.user', fn (Builder $query) => $query
                ->where('status', UserStatus::Active))
            ->with([
                'sellerProfile' => fn ($query) => $query->select([
                    'id',
                    'display_name',
                    'slug',
                    'seller_type',
                    'verification_status',
                    'district',
                    'village',
                    'rating_average',
                    'rating_count',
                ]),
                'category' => fn ($query) => $query->select(['id', 'name', 'slug']),
                'primaryImage' => fn ($query) => $query->select([
                    'id',
                    'product_id',
                    'disk',
                    'path',
                    'alt_text',
                ]),
            ]);

        $space === null
            ? $this->applyAllSpacesVisibility($query)
            : $this->applySpaceVisibility($query, $space);

        $this->applyCategoryFilter($query, $category);

        if ($seller !== null) {
            $query->where('seller_profile_id', $seller instanceof SellerProfile ? $seller->getKey() : $seller);
        }

        return $this->applySort($query, $sort);
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(
        ?ProductListingSpace $space = null,
        int|string|null $category = null,
        SellerProfile|int|null $seller = null,
        CatalogSort|string|null $sort = null,
        int $perPage = self::DEFAULT_PAGE_SIZE,
    ): LengthAwarePaginator {
        return $this->build($space, $category, $seller, $sort)
            ->paginate(max(1, min($perPage, self::MAX_PAGE_SIZE)))
            ->withQueryString();
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applyAllSpacesVisibility(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where(function (Builder $query): void {
                $this->applySpaceVisibility($query, ProductListingSpace::Pasar);
            })->orWhere(function (Builder $query): void {
                $this->applySpaceVisibility($query, ProductListingSpace::Umkm);
            });
        });
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applySpaceVisibility(Builder $query, ProductListingSpace $space): void
    {
        $query->where('listing_space', $space)
            ->whereHas('category', fn (Builder $query) => $query
                ->where('is_active', true)
                ->whereIn('marketplace_scope', [
                    CategoryMarketplaceScope::All,
                    CategoryMarketplaceScope::from($space->value),
                ]));

        if ($space === ProductListingSpace::Pasar) {
            $query->where('expires_at', '>', now());

            return;
        }

        $query->whereHas('sellerProfile', fn (Builder $query) => $query
            ->where('seller_type', SellerType::Merchant)
            ->where('verification_status', SellerVerificationStatus::Verified));
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applyCategoryFilter(Builder $query, int|string|null $category): void
    {
        if (is_int($category) || (is_string($category) && ctype_digit($category))) {
            $query->where('category_id', (int) $category);
        } elseif (is_string($category) && $category !== '') {
            $query->whereHas('category', fn (Builder $query) => $query->where('slug', $category));
        }
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function applySort(Builder $query, CatalogSort|string|null $sort): Builder
    {
        $sort = $sort instanceof CatalogSort
            ? $sort
            : CatalogSort::tryFrom((string) $sort) ?? CatalogSort::Latest;

        return match ($sort) {
            CatalogSort::PriceAscending => $query
                ->orderBy('price')
                ->orderByDesc('published_at')
                ->orderByDesc('id'),
            CatalogSort::PriceDescending => $query
                ->orderByDesc('price')
                ->orderByDesc('published_at')
                ->orderByDesc('id'),
            CatalogSort::Latest => $query
                ->orderByDesc('published_at')
                ->orderByDesc('id'),
        };
    }
}
