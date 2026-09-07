<?php

namespace App\Services\Catalog;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProductImageStorage
{
    public function store(UploadedFile $file, Product $product): string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            throw new RuntimeException('Ekstensi GD dengan dukungan WebP diperlukan untuk memproses foto produk.');
        }

        $contents = $file->get();
        $size = @getimagesizefromstring($contents);

        if ($size === false
            || ! in_array($size['mime'] ?? null, ['image/jpeg', 'image/png', 'image/webp'], true)
            || $size[0] > 6000
            || $size[1] > 6000
            || ($size[0] * $size[1]) > 16_777_216) {
            throw ValidationException::withMessages(['images' => 'Foto produk tidak dapat diproses dengan aman.']);
        }

        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            throw ValidationException::withMessages(['images' => 'Foto produk tidak dapat diproses dengan aman.']);
        }

        $outputLevel = ob_get_level();

        try {
            imagealphablending($image, true);
            imagesavealpha($image, true);
            ob_start();
            $success = imagewebp($image, null, 82);
            $encoded = ob_get_clean();
        } finally {
            while (ob_get_level() > $outputLevel) {
                ob_end_clean();
            }
        }

        if (! $success || ! is_string($encoded) || $encoded === '') {
            throw new RuntimeException('Foto produk gagal diproses.');
        }

        $path = 'products/'.$product->id.'/'.Str::uuid().'.webp';
        if (! Storage::disk('public')->put($path, $encoded)) {
            throw new RuntimeException('Foto produk gagal disimpan.');
        }

        return $path;
    }
}
