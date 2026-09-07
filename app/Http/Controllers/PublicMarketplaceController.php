<?php

namespace App\Http\Controllers;

use App\Enums\CatalogSort;
use App\Enums\ProductListingSpace;
use App\Services\Catalog\PublicCatalogQuery;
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
            'metaDescription' => Str::limit(strip_tags($product->description), 155),
        ]);
    }

    public function seller(string $slug, PublicCatalogQuery $catalog): View
    {
        $seller = $catalog->findSellerBySlug($slug);

        return view('marketplace.seller', [
            'seller' => $seller,
            'products' => $catalog->paginate(seller: $seller),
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
