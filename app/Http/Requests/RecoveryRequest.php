<?php

namespace App\Http\Requests;

use App\Services\Identity\IndonesianMobileNumber;
use Illuminate\Foundation\Http\FormRequest;

class RecoveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');
        if (is_string($phone)) {
            $this->merge(['phone' => IndonesianMobileNumber::normalize($phone) ?? $phone]);
        }
    }

    public function rules(): array
    {
        return ['phone' => ['bail', 'required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
            if (IndonesianMobileNumber::normalize($value) === null) {
                $fail('Masukkan nomor ponsel Indonesia yang valid.');
            }
        }]];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'recovery_token.regex' => 'Token pemulihan tidak valid atau sudah kedaluwarsa.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sesuai.',
            'password.min' => 'Kata sandi minimal 12 karakter.',
            'password.letters' => 'Kata sandi harus mengandung huruf.',
            'password.numbers' => 'Kata sandi harus mengandung angka.',
        ];
    }

    public function attributes(): array
    {
        return ['phone' => 'Nomor WhatsApp', 'recovery_token' => 'Token pemulihan', 'password' => 'Kata sandi', 'password_confirmation' => 'Konfirmasi kata sandi'];
    }
}
