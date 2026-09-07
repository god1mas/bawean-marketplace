<?php

namespace App\Services\Catalog;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class UpdateProductService
{
    public function __construct(private ProductImageStorage $imageStorage) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, UploadedFile>  $newImages
     * @param  array<int, int|string>  $removeImageIds
     */
    public function update(
        Product $product,
        User $actor,
        array $attributes,
        array $newImages = [],
        array $removeImageIds = [],
        int|string|null $primaryImageId = null,
    ): Product {
        $storedPaths = [];
        $removedFiles = [];

        try {
            $updated = DB::transaction(function () use (
                $product,
                $actor,
                $attributes,
                $newImages,
                $removeImageIds,
                $primaryImageId,
                &$storedPaths,
                &$removedFiles,
            ): Product {
                $product = Product::query()->lockForUpdate()->findOrFail($product->id);
                Gate::forUser($actor)->authorize('update', $product);

                $category = Category::query()->whereKey($attributes['category_id'])->lockForUpdate()->first();
                $compatible = $category !== null
                    && $category->is_active
                    && ($category->marketplace_scope === CategoryMarketplaceScope::All
                        || $category->marketplace_scope->value === $product->listing_space->value);
                if (! $compatible) {
                    throw ValidationException::withMessages([
                        'category_id' => 'Kategori tidak tersedia untuk ruang pasar produk ini.',
                    ]);
                }

                $images = $product->images()->lockForUpdate()->get();
                $removeIds = array_values(array_unique(array_map('intval', $removeImageIds)));
                $removing = $images->whereIn('id', $removeIds);
                if ($removing->count() !== count($removeIds)) {
                    throw ValidationException::withMessages(['remove_images' => 'Pilihan foto yang dihapus tidak valid.']);
                }

                $primaryId = $primaryImageId === null ? null : (int) $primaryImageId;
                if ($primaryId !== null && (! $images->contains('id', $primaryId) || in_array($primaryId, $removeIds, true))) {
                    throw ValidationException::withMessages(['primary_image_id' => 'Foto utama harus berasal dari produk ini dan tidak dihapus.']);
                }

                $remainingCount = $images->count() - count($removeIds);
                $finalCount = $remainingCount + count($newImages);
                if ($finalCount > 6) {
                    throw ValidationException::withMessages(['images' => 'Maksimal enam foto untuk satu produk.']);
                }
                if ($product->status === ProductStatus::Active && $finalCount < 1) {
                    throw ValidationException::withMessages(['images' => 'Produk aktif harus memiliki foto utama.']);
                }

                $product->fill([
                    'category_id' => $category->id,
                    'title' => $attributes['title'],
                    'description' => $attributes['description'],
                    'price' => $attributes['price'],
                    'condition' => ProductCondition::from($attributes['condition']),
                    'stock_quantity' => $attributes['stock_quantity'] ?? null,
                    'unit' => $attributes['unit'] ?? null,
                    'district' => $attributes['district'],
                    'village' => $attributes['village'],
                    'fulfillment_modes' => array_values($attributes['fulfillment_modes']),
                ]);
                $product->save();

                foreach ($removing as $image) {
                    $removedFiles[] = [$image->disk, $image->path];
                    $image->delete();
                }

                $nextOrder = (int) ($product->images()->max('sort_order') ?? -1) + 1;
                foreach (array_values($newImages) as $index => $image) {
                    $path = $this->imageStorage->store($image, $product);
                    $storedPaths[] = $path;

                    $record = $product->images()->make([
                        'alt_text' => Str::limit($product->title.' — foto '.($nextOrder + $index + 1), 180, ''),
                        'sort_order' => $nextOrder + $index,
                    ]);
                    $record->disk = 'public';
                    $record->path = $path;
                    $record->save();
                }

                $remainingImages = $product->images()->get();
                $selectedPrimary = $primaryId !== null
                    ? $remainingImages->firstWhere('id', $primaryId)
                    : $remainingImages->firstWhere('is_primary', true) ?? $remainingImages->first();

                if ($selectedPrimary instanceof ProductImage) {
                    $selectedPrimary->markAsPrimary();
                }

                return $product->refresh()->load(['category', 'images']);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $exception;
        }

        foreach ($removedFiles as [$disk, $path]) {
            Storage::disk($disk)->delete($path);
        }

        return $updated;
    }
}
