<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

final class PasswordRules
{
    public static function confirmed(): array
    {
        return [
            'bail', 'required', 'string', 'confirmed', Password::min(12)->letters()->numbers(),
            function (string $attribute, mixed $value, Closure $fail): void {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Kata sandi maksimal 72 byte dan tidak boleh berisi karakter null.');
                }
            },
        ];
    }
}
