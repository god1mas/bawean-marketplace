<?php

namespace App\Http\Controllers;

use App\Enums\CatalogSort;
use App\Enums\ProductListingSpace;
use App\Enums\ReviewModerationStatus;
use App\Models\Favorite;
use App\Models\Review;
use App\Services\Catalog\PublicCatalogQuery;
use App\Services\Engagement\ReviewEligibilityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicMarketplaceController extends Controller
{
    public function home(PublicCatalogQuery $catalog): View
    {
        return view('welcome', [
            'categories' => $catalog->categories(limit: 8),
            'umkmProducts' => $catalog->preview(ProductListingSpace::Umkm),
            'pasarProducts' => $catalog->preview(ProductListingSpace::Pasar),
        ]);
    }

    public function umkm(Request $request, PublicCatalogQuery $catalog): View
    {
        return $this->browse($request, $catalog, ProductListingSpace::Umkm);
    }

    public function pasar(Request $request, PublicCatalogQuery $catalog): View
    {
        return $this->browse($request, $catalog, ProductListingSpace::Pasar);
    }

    public function search(Request $request, PublicCatalogQuery $catalog): View
    {
        $search = $this->stringQuery($request, 'q');
        $space = ProductListingSpace::tryFrom($this->stringQuery($request, 'space') ?? '');
        $category = $this->stringQuery($request, 'category');
        $sort = CatalogSort::tryFrom($this->stringQuery($request, 'sort') ?? '') ?? CatalogSort::Latest;

        return view('marketplace.search', [
            'search' => $search,
            'space' => $space,
            'selectedCategory' => $category,
            'selectedSort' => $sort,
            'categories' => $catalog->categories($space),
            'products' => $search === null ? null : $catalog->paginate(
                space: $space,
                category: $category,
                sort: $sort,
                search: $search,
            ),
        ]);
    }

    public function product(string $slug, PublicCatalogQuery $catalog): View
    {
        $product = $catalog->findProductBySlug($slug);

        return view('marketplace.product', [
            'product' => $product,
            'isFavorite' => auth()->check() && Favorite::query()
                ->where('user_id', auth()->id())
                ->where('product_id', $product->getKey())
                ->exists(),
            'metaDescription' => Str::limit(strip_tags($product->description), 155),
        ]);
    }

    public function seller(string $slug, PublicCatalogQuery $catalog, ReviewEligibilityService $eligibility): View
    {
        $seller = $catalog->findSellerBySlug($slug);
        $user = auth()->user();
        $hasReviewed = $user !== null && Review::query()
            ->where('reviewer_user_id', $user->getKey())
            ->where('seller_profile_id', $seller->getKey())
            ->exists();
        $reviewAvailableAt = $user !== null && ! $hasReviewed
            ? $eligibility->availableAt($user, $seller)
            : null;

        return view('marketplace.seller', [
            'seller' => $seller,
            'products' => $catalog->paginate(seller: $seller),
            'reviews' => Review::query()
                ->where('seller_profile_id', $seller->getKey())
                ->where('moderation_status', ReviewModerationStatus::Visible)
                ->with('reviewer:id,name')
                ->latest()
                ->paginate(10, ['*'], 'reviews'),
            'canReview' => $reviewAvailableAt?->lessThanOrEqualTo(now()) ?? false,
            'hasReviewed' => $hasReviewed,
            'reviewAvailableAt' => $reviewAvailableAt,
            'metaDescription' => $seller->bio
                ? Str::limit(strip_tags($seller->bio), 155)
                : 'Lihat produk aktif dari '.$seller->display_name.' di Bawean Marketplace.',
        ]);
    }

    private function browse(
        Request $request,
        PublicCatalogQuery $catalog,
        ProductListingSpace $space,
    ): View {
        $category = $this->stringQuery($request, 'category');
        $sort = CatalogSort::tryFrom($this->stringQuery($request, 'sort') ?? '') ?? CatalogSort::Latest;

        return view('marketplace.index', [
            'space' => $space,
            'categories' => $catalog->categories($space),
            'products' => $catalog->paginate(space: $space, category: $category, sort: $sort),
            'selectedCategory' => $category,
            'selectedSort' => $sort,
        ]);
    }

    private function stringQuery(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' && mb_strlen($value) <= 100 ? $value : null;
    }
}
