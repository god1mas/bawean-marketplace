<?php

namespace App\Http\Requests;

use App\Services\Identity\IndonesianMobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivateSellerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('whatsapp_number'))) {
            $this->merge([
                'whatsapp_number' => IndonesianMobileNumber::normalize($this->input('whatsapp_number'))
                    ?? $this->input('whatsapp_number'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'display_name' => ['bail', 'required', 'string', 'max:120'],
            'bio' => ['bail', 'nullable', 'string', 'max:2000'],
            'whatsapp_number' => ['bail', 'required', 'string', 'max:20', 'regex:/\A\+628[1-9][0-9]{7,10}\z/'],
            'district' => ['bail', 'required', 'string', Rule::in(['Sangkapura', 'Tambak'])],
            'village' => ['bail', 'required', 'string', 'max:100'],
            'address_text' => ['bail', 'nullable', 'string', 'max:255'],
            'seller_policy' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'whatsapp_number.regex' => 'Masukkan nomor ponsel Indonesia yang valid, misalnya format 08 atau +628.',
            'district.in' => 'Pilih kecamatan Sangkapura atau Tambak.',
            'seller_policy.accepted' => 'Persetujuan kebijakan penjual diperlukan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'display_name' => 'Nama penjual',
            'bio' => 'Deskripsi',
            'whatsapp_number' => 'Nomor WhatsApp publik',
            'district' => 'Kecamatan',
            'village' => 'Desa',
            'address_text' => 'Petunjuk alamat',
            'seller_policy' => 'Persetujuan kebijakan penjual',
        ];
    }
}
