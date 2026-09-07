<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $this->user() !== null
            && $product instanceof Product
            && Gate::forUser($this->user())->allows('update', $product);
    }

    public function rules(): array
    {
        return array_merge(
            StoreProductRequest::editableRules(),
            StoreProductRequest::imageRules(),
            StoreProductRequest::systemFieldRules(),
            [
                'listing_space' => ['prohibited'],
                'remove_images' => ['nullable', 'array', 'max:6'],
                'remove_images.*' => ['bail', 'integer', 'distinct'],
                'primary_image_id' => ['bail', 'nullable', 'integer'],
            ],
        );
    }

    public function messages(): array
    {
        return (new StoreProductRequest)->messages() + [
            'remove_images.*.integer' => 'Pilihan foto yang dihapus tidak valid.',
            'primary_image_id.integer' => 'Pilihan foto utama tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return (new StoreProductRequest)->attributes() + [
            'listing_space' => 'Ruang pasar',
            'remove_images' => 'Foto yang dihapus',
            'primary_image_id' => 'Foto utama',
        ];
    }
}
