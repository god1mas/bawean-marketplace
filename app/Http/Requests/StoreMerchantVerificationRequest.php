<?php

namespace App\Http\Requests;

use App\Enums\VerificationEvidenceType;
use App\Services\Identity\IndonesianMobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreMerchantVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->sellerProfile !== null;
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
            'business_name' => ['bail', 'required', 'string', 'max:150'],
            'owner_name' => ['bail', 'required', 'string', 'max:120'],
            'business_category' => ['bail', 'required', 'string', 'max:100'],
            'business_description' => ['bail', 'required', 'string', 'max:5000'],
            'business_number' => ['bail', 'nullable', 'string', 'max:100', 'regex:/\A[\pL\pN .\/-]+\z/u'],
            'district' => ['bail', 'required', 'string', Rule::in(['Sangkapura', 'Tambak'])],
            'village' => ['bail', 'required', 'string', 'max:100'],
            'address' => ['bail', 'required', 'string', 'max:255'],
            'whatsapp_number' => ['bail', 'required', 'string', 'max:20', 'regex:/\A\+628[1-9][0-9]{7,10}\z/'],
            'evidence_category' => ['bail', 'required', Rule::enum(VerificationEvidenceType::class)],
            'evidence_files' => ['bail', 'required', 'array', 'min:1', 'max:6'],
            'evidence_files.*' => [
                'bail',
                'required',
                File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(5 * 1024),
                'mimetypes:image/jpeg,image/png,application/pdf',
            ],
            'seller_profile_id' => ['prohibited'],
            'status' => ['prohibited'],
            'active_seller_profile_id' => ['prohibited'],
            'reviewed_by' => ['prohibited'],
            'reviewed_at' => ['prohibited'],
            'reviewing_at' => ['prohibited'],
            'admin_note' => ['prohibited'],
            'verified_by' => ['prohibited'],
            'verified_at' => ['prohibited'],
            'seller_type' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'disk' => ['prohibited'],
            'path' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute melewati batas yang diizinkan.',
            'business_number.regex' => 'Nomor izin usaha hanya boleh berisi huruf, angka, spasi, titik, garis miring, atau tanda hubung.',
            'district.in' => 'Pilih kecamatan Sangkapura atau Tambak.',
            'whatsapp_number.regex' => 'Masukkan nomor ponsel Indonesia yang valid, misalnya format 08 atau +628.',
            'evidence_category.enum' => 'Pilih kategori bukti usaha yang tersedia.',
            'evidence_files.min' => 'Unggah minimal satu bukti usaha.',
            'evidence_files.max' => 'Maksimal enam file bukti untuk satu pengajuan.',
            'evidence_files.*.mimes' => 'Bukti harus berupa JPEG, PNG, atau PDF yang valid.',
            'evidence_files.*.mimetypes' => 'Isi file bukti harus berupa JPEG, PNG, atau PDF yang valid.',
            'evidence_files.*.max' => 'Ukuran setiap bukti maksimal 5 MB.',
            'prohibited' => ':attribute ditetapkan oleh sistem dan tidak boleh dikirim.',
        ];
    }

    public function attributes(): array
    {
        return [
            'business_name' => 'Nama usaha',
            'owner_name' => 'Nama penanggung jawab',
            'business_category' => 'Kategori usaha',
            'business_description' => 'Deskripsi usaha',
            'business_number' => 'NIB atau nomor izin usaha',
            'district' => 'Kecamatan usaha',
            'village' => 'Desa usaha',
            'address' => 'Alamat usaha',
            'whatsapp_number' => 'Nomor WhatsApp usaha',
            'evidence_category' => 'Kategori bukti',
            'evidence_files' => 'Bukti usaha',
            'evidence_files.*' => 'Bukti usaha',
        ];
    }
}
