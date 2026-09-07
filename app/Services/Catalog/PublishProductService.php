<?php

namespace App\Services\Catalog;

use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PublishProductService
{
    public function __construct(private ProductPublicationValidator $validator) {}

    public function publish(Product $product, User $actor): Product
    {
        return DB::transaction(function () use ($product, $actor): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            Gate::forUser($actor)->authorize('publish', $product);

            if ($product->status === ProductStatus::Active) {
                return $product;
            }

            if ($product->status !== ProductStatus::Draft) {
                throw ValidationException::withMessages(['status' => 'Hanya draft yang dapat diterbitkan.']);
            }

            if ($product->moderation_status !== ProductModerationStatus::None) {
                throw ValidationException::withMessages(['moderation_status' => 'Listing belum dapat diterbitkan.']);
            }

            $this->validator->validate($product);

            $publishedAt = now();
            $product->status = ProductStatus::Active;
            $product->published_at = $publishedAt;
            $product->expires_at = $product->listing_space === ProductListingSpace::Pasar
                ? $publishedAt->copy()->addDays(30)
                : null;
            $product->save();

            return $product->refresh();
        });
    }
}
