<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Catalog\ProductLifecycleService;
use App\Services\Catalog\PublishProductService;
use App\Services\Catalog\RenewPasarListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SellerProductLifecycleController extends Controller
{
    public function publish(Request $request, Product $product, PublishProductService $publisher): RedirectResponse
    {
        $publisher->publish($product, $request->user());

        return $this->done('Produk berhasil diterbitkan.');
    }

    public function outOfStock(Request $request, Product $product, ProductLifecycleService $lifecycle): RedirectResponse
    {
        $lifecycle->markOutOfStock($product, $request->user());

        return $this->done('Produk ditandai stok habis.');
    }

    public function reactivate(Request $request, Product $product, ProductLifecycleService $lifecycle): RedirectResponse
    {
        $lifecycle->reactivate($product, $request->user());

        return $this->done('Produk kembali aktif.');
    }

    public function sold(Request $request, Product $product, ProductLifecycleService $lifecycle): RedirectResponse
    {
        $lifecycle->markSold($product, $request->user());

        return $this->done('Produk ditandai terjual.');
    }

    public function archive(Request $request, Product $product, ProductLifecycleService $lifecycle): RedirectResponse
    {
        $lifecycle->archive($product, $request->user());

        return $this->done('Produk berhasil diarsipkan.');
    }

    public function renew(Request $request, Product $product, RenewPasarListingService $renewal): RedirectResponse
    {
        $renewal->renew($product, $request->user());

        return $this->done('Masa tayang listing berhasil diperpanjang.');
    }

    private function done(string $message): RedirectResponse
    {
        return back()->with('status', $message);
    }
}
