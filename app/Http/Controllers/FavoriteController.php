<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Product;
use App\Services\Catalog\PublicCatalogQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request, PublicCatalogQuery $catalog): View
    {
        $products = $catalog->build()
            ->whereHas('favorites', fn ($query) => $query->where('user_id', $request->user()->getKey()))
            ->paginate(12);

        return view('favorites.index', compact('products'));
    }

    public function store(Request $request, Product $product, PublicCatalogQuery $catalog): RedirectResponse
    {
        $product = $catalog->findContactableProduct($product->getKey());

        Favorite::query()->insertOrIgnore([
            'user_id' => $request->user()->getKey(),
            'product_id' => $product->getKey(),
            'created_at' => now(),
        ]);

        return back()->with('status', 'Produk disimpan ke favorit.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        Favorite::query()
            ->where('user_id', $request->user()->getKey())
            ->where('product_id', $product->getKey())
            ->delete();

        return back()->with('status', 'Produk dihapus dari favorit.');
    }
}
