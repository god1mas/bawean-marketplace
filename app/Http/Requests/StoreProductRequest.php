<?php

namespace App\Http\Requests;

use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return array_merge([
            'listing_space' => ['bail', 'required', Rule::enum(ProductListingSpace::class)],
        ], self::editableRules(), self::imageRules(), self::systemFieldRules());
    }

    /** @return array<string, array<int, mixed>> */
    public static function editableRules(): array
    {
        return [
            'category_id' => ['bail', 'required', 'integer'],
            'title' => ['bail', 'required', 'string', 'max:160'],
            'description' => ['bail', 'required', 'string', 'max:5000'],
            'price' => ['bail', 'required', 'integer', 'min:1'],
            'condition' => ['bail', 'required', Rule::enum(ProductCondition::class)],
            'stock_quantity' => ['bail', 'nullable', 'integer', 'min:0'],
            'unit' => ['bail', 'nullable', 'string', 'max:30'],
            'district' => ['bail', 'required', 'string', Rule::in(['Sangkapura', 'Tambak'])],
            'village' => ['bail', 'required', 'string', 'max:100'],
            'fulfillment_modes' => ['required', 'array', 'min:1'],
            'fulfillment_modes.*' => ['bail', 'string', 'distinct', Rule::in(['cod', 'pickup', 'local_delivery'])],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public static function imageRules(): array
    {
        return [
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => [
                'bail',
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(5 * 1024)
                    ->dimensions(Rule::dimensions()->maxWidth(6000)->maxHeight(6000)),
            ],
        ];
    }

    /** @return array<string, array<int, string>> */
    public static function systemFieldRules(): array
    {
        return [
            'seller_profile_id' => ['prohibited'],
            'slug' => ['prohibited'],
            'status' => ['prohibited'],
            'moderation_status' => ['prohibited'],
            'published_at' => ['prohibited'],
            'expires_at' => ['prohibited'],
            'renewed_at' => ['prohibited'],
            'is_featured' => ['prohibited'],
            'view_count' => ['prohibited'],
            'image_path' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute belum memenuhi nilai minimum.',
            'max' => ':attribute melewati batas yang diizinkan.',
            'images.max' => 'Maksimal enam foto untuk satu produk.',
            'images.*.image' => 'File foto harus berupa gambar yang valid.',
            'images.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'images.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
            'prohibited' => ':attribute ditetapkan oleh sistem dan tidak boleh dikirim.',
        ];
    }

    public function attributes(): array
    {
        return [
            'listing_space' => 'Ruang pasar',
            'category_id' => 'Kategori',
            'title' => 'Nama produk',
            'description' => 'Deskripsi',
            'price' => 'Harga',
            'condition' => 'Kondisi',
            'stock_quantity' => 'Stok',
            'unit' => 'Satuan',
            'district' => 'Kecamatan',
            'village' => 'Desa',
            'fulfillment_modes' => 'Cara penyerahan',
            'images' => 'Foto produk',
            'images.*' => 'Foto produk',
        ];
    }
}
