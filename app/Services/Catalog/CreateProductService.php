<?php

namespace App\Services\Catalog;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\Merchant\MerchantPublishingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateProductService
{
    public function __construct(
        private MerchantPublishingService $merchantPublishing,
        private ProductImageStorage $imageStorage,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, UploadedFile>  $images
     */
    public function create(User $actor, array $attributes, array $images = []): Product
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($actor, $attributes, $images, &$storedPaths): Product {
                Gate::forUser($actor)->authorize('create', Product::class);

                $seller = SellerProfile::query()
                    ->where('user_id', $actor->id)
                    ->lockForUpdate()
                    ->first();

                if ($seller === null) {
                    throw new AuthorizationException('Profil penjual diperlukan.');
                }

                $space = ProductListingSpace::from($attributes['listing_space']);
                $condition = ProductCondition::from($attributes['condition']);
                $category = Category::query()->whereKey($attributes['category_id'])->lockForUpdate()->first();

                $this->ensureSpaceEligibility($seller, $space);
                $this->ensureCategoryCompatibility($category, $space);

                $product = $seller->products()->make([
                    'category_id' => $category->id,
                    'listing_space' => $space,
                    'title' => $attributes['title'],
                    'description' => $attributes['description'],
                    'price' => $attributes['price'],
                    'condition' => $condition,
                    'stock_quantity' => $attributes['stock_quantity'] ?? null,
                    'unit' => $attributes['unit'] ?? null,
                    'district' => $attributes['district'],
                    'village' => $attributes['village'],
                    'fulfillment_modes' => array_values($attributes['fulfillment_modes']),
                ]);
                $product->slug = $this->uniqueSlug($product->title);
                $product->save();

                foreach (array_values($images) as $index => $image) {
                    $path = $this->imageStorage->store($image, $product);
                    $storedPaths[] = $path;

                    $record = $product->images()->make([
                        'alt_text' => Str::limit($product->title.' — foto '.($index + 1), 180, ''),
                        'sort_order' => $index,
                    ]);
                    $record->disk = 'public';
                    $record->path = $path;
                    $record->is_primary = $index === 0;
                    $record->save();
                }

                return $product->load(['category', 'images']);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $exception;
        }
    }

    private function ensureSpaceEligibility(SellerProfile $seller, ProductListingSpace $space): void
    {
        if ($space === ProductListingSpace::Umkm) {
            $this->merchantPublishing->ensureEligible($seller);
        }
    }

    private function ensureCategoryCompatibility(?Category $category, ProductListingSpace $space): void
    {
        $compatible = $category !== null
            && $category->is_active
            && ($category->marketplace_scope === CategoryMarketplaceScope::All
                || $category->marketplace_scope->value === $space->value);

        if (! $compatible) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori tidak tersedia untuk ruang pasar yang dipilih.',
            ]);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'produk';
        $candidate = $base;

        while (Product::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.Str::lower(Str::random(8));
        }

        return $candidate;
    }
}
