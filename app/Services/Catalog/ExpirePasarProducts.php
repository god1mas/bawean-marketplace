<?php

namespace App\Services\Catalog;

use App\Enums\ProductListingSpace;
use App\Enums\ProductStatus;
use App\Models\Product;

class ExpirePasarProducts
{
    public function run(): int
    {
        return Product::query()
            ->where('listing_space', ProductListingSpace::Pasar->value)
            ->where('status', ProductStatus::Active->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => ProductStatus::Expired->value,
                'updated_at' => now(),
            ]);
    }
}
