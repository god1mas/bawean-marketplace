<?php

namespace App\Services\Catalog;

use App\Enums\CatalogSort;
use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerOperationalStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PublicCatalogQuery
{
    private const DEFAULT_PAGE_SIZE = 12;

    private const MAX_PAGE_SIZE = 48;

    /**
     * Return active categories that can be used in a public marketplace filter.
     *
     * @return Collection<int, Category>
     */
    public function categories(?ProductListingSpace $space = null, ?int $limit = null): Collection
    {
        $query = Category::query()
            ->select(['id', 'name', 'slug', 'marketplace_scope'])
            ->where('is_active', true);

        if ($space !== null) {
            $query->whereIn('marketplace_scope', [
                CategoryMarketplaceScope::All,
                CategoryMarketplaceScope::from($space->value),
            ]);
        }

        $query->orderBy('sort_order')->orderBy('name');

        if ($limit !== null) {
            $query->limit(max(1, min($limit, 12)));
        }

        return $query->get();
    }

    /**
     * Return a small eager-loaded preview for the homepage.
     *
     * @return Collection<int, Product>
     */
    public function preview(ProductListingSpace $space, int $limit = 4): Collection
    {
        return $this->build(space: $space, sort: CatalogSort::Latest)
            ->limit(max(1, min($limit, 8)))
            ->get();
    }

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
        ?string $search = null,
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
            ->whereHas('sellerProfile', fn (Builder $query) => $query
                ->where('operational_status', SellerOperationalStatus::Active))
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
        $this->applySearchFilter($query, $search);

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
        ?string $search = null,
    ): LengthAwarePaginator {
        return $this->build($space, $category, $seller, $sort, $search)
            ->paginate(max(1, min($perPage, self::MAX_PAGE_SIZE)))
            ->withQueryString();
    }

    public function findProductBySlug(string $slug): Product
    {
        $query = Product::query()
            ->select([
                'id',
                'seller_profile_id',
                'category_id',
                'listing_space',
                'status',
                'title',
                'slug',
                'description',
                'price',
                'condition',
                'stock_quantity',
                'unit',
                'district',
                'village',
                'fulfillment_modes',
                'updated_at',
            ])
            ->whereIn('status', [ProductStatus::Active, ProductStatus::OutOfStock, ProductStatus::Sold])
            ->where('moderation_status', ProductModerationStatus::None)
            ->whereHas('sellerProfile', fn (Builder $query) => $query
                ->where('operational_status', SellerOperationalStatus::Active))
            ->whereHas('sellerProfile.user', fn (Builder $query) => $query->where('status', UserStatus::Active))
            ->where(function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('listing_space', ProductListingSpace::Pasar)
                        ->whereHas('category', fn (Builder $query) => $query
                            ->where('is_active', true)
                            ->whereIn('marketplace_scope', [CategoryMarketplaceScope::All, CategoryMarketplaceScope::Pasar]))
                        ->where(function (Builder $query): void {
                            $query->whereIn('status', [ProductStatus::OutOfStock, ProductStatus::Sold])
                                ->orWhere('expires_at', '>', now());
                        });
                })->orWhere(function (Builder $query): void {
                    $query->where('listing_space', ProductListingSpace::Umkm)
                        ->whereHas('category', fn (Builder $query) => $query
                            ->where('is_active', true)
                            ->whereIn('marketplace_scope', [CategoryMarketplaceScope::All, CategoryMarketplaceScope::Umkm]))
                        ->whereHas('sellerProfile', fn (Builder $query) => $query
                            ->where('seller_type', SellerType::Merchant)
                            ->where('verification_status', SellerVerificationStatus::Verified));
                });
            })
            ->with([
                'sellerProfile' => fn ($query) => $query->select([
                    'id', 'display_name', 'slug', 'seller_type', 'verification_status',
                    'district', 'village', 'rating_average', 'rating_count',
                ]),
                'category' => fn ($query) => $query->select(['id', 'name', 'slug']),
                'images' => fn ($query) => $query->select([
                    'id', 'product_id', 'disk', 'path', 'alt_text', 'sort_order',
                ]),
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        return $query;
    }

    public function findContactableProduct(int $id): Product
    {
        return $this->build()
            ->addSelect(['status'])
            ->with(['sellerProfile' => fn ($query) => $query->select([
                'id', 'display_name', 'slug', 'whatsapp_number', 'seller_type',
                'verification_status', 'district', 'village', 'rating_average', 'rating_count',
            ])])
            ->findOrFail($id);
    }

    public function findSellerBySlug(string $slug): SellerProfile
    {
        return SellerProfile::query()
            ->select([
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
            ])
            ->where('operational_status', SellerOperationalStatus::Active)
            ->whereHas('user', fn (Builder $query) => $query->where('status', UserStatus::Active))
            ->where('slug', $slug)
            ->firstOrFail();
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
     */
    private function applySearchFilter(Builder $query, ?string $search): void
    {
        if ($search === null || $search === '') {
            return;
        }

        $like = '%'.addcslashes($search, '\\%_').'%';

        $query->where(function (Builder $query) use ($search, $like): void {
            $query->whereFullText(['title', 'description'], $search)
                ->orWhereHas('sellerProfile', fn (Builder $query) => $query->where('display_name', 'like', $like))
                ->orWhereHas('category', fn (Builder $query) => $query->where('name', 'like', $like));
        });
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
