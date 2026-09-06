<?php

namespace App\Http\Requests;

use App\Support\PasswordRules;

class ResetPasswordRequest extends RecoveryRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'recovery_token' => ['bail', 'required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'password' => PasswordRules::confirmed(),
            'password_confirmation' => ['required', 'string'],
        ];
    }
}
