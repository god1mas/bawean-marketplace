<?php

namespace App\Http\Requests;

use App\Services\Identity\IndonesianMobileNumber;
use App\Support\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => IndonesianMobileNumber::normalize($this->input('phone')) ?? $this->input('phone')]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100'],
            'phone' => ['bail', 'required', 'string', 'regex:/\A\+628[1-9][0-9]{7,10}\z/', Rule::unique('users', 'phone')],
            'email' => ['bail', 'nullable', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'district' => ['bail', 'required', 'string', Rule::in(['Sangkapura', 'Tambak'])],
            'village' => ['bail', 'required', 'string', 'max:100'],
            'password' => PasswordRules::confirmed(),
            'password_confirmation' => ['required', 'string'],
            'consent' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'phone.regex' => 'Masukkan nomor ponsel Indonesia yang valid, misalnya format 08 atau +628.',
            'unique' => ':attribute tidak dapat digunakan. Periksa kembali data Anda.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'district.in' => 'Pilih kecamatan Sangkapura atau Tambak.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sesuai.',
            'password.min' => 'Kata sandi minimal 12 karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
            'consent.accepted' => 'Persetujuan diperlukan untuk membuat akun.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama', 'phone' => 'Nomor WhatsApp', 'email' => 'Email',
            'district' => 'Kecamatan', 'village' => 'Desa', 'password' => 'Kata sandi',
            'password_confirmation' => 'Konfirmasi kata sandi', 'consent' => 'Persetujuan',
        ];
    }
}
