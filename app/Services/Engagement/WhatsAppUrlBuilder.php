<?php

namespace App\Services\Engagement;

use App\Models\Product;

class WhatsAppUrlBuilder
{
    public function forProduct(Product $product): string
    {
        $phone = ltrim($product->sellerProfile->whatsapp_number, '+');
        $message = sprintf(
            'Halo, saya tertarik dengan %s di Bawean Marketplace: %s',
            $product->title,
            route('marketplace.product', $product->slug),
        );

        return 'https://wa.me/'.rawurlencode($phone).'?text='.rawurlencode($message);
    }
}
