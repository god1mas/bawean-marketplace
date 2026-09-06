<?php

namespace App\Http\Requests;

use App\Services\Identity\IndonesianMobileNumber;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
        return [
            'phone' => ['bail', 'required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (IndonesianMobileNumber::normalize($value) === null) {
                    $fail('Masukkan nomor ponsel Indonesia yang valid dengan format 08 atau +628.');
                }
            }],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.string' => 'Nomor WhatsApp harus berupa teks.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks.',
        ];
    }
}
