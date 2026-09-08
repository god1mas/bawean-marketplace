<?php

namespace App\Http\Controllers;

use App\Models\ContactClick;
use App\Models\Product;
use App\Services\Catalog\PublicCatalogQuery;
use App\Services\Engagement\WhatsAppUrlBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductContactController extends Controller
{
    public function __invoke(
        Request $request,
        Product $product,
        PublicCatalogQuery $catalog,
        WhatsAppUrlBuilder $urlBuilder,
    ): RedirectResponse {
        $product = $catalog->findContactableProduct($product->getKey());

        $click = new ContactClick;
        $click->product()->associate($product);
        $click->sellerProfile()->associate($product->sellerProfile);
        $click->user()->associate($request->user());
        $click->source = 'direct';
        $click->clicked_at = now();
        $click->save();

        return redirect()->away($urlBuilder->forProduct($product));
    }
}
