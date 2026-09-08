<?php

namespace App\Http\Requests;

use App\Enums\VerificationEvidenceType;
use Illuminate\Validation\Rule;

class ReviseMerchantVerificationRequest extends StoreMerchantVerificationRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'evidence_category' => ['bail', 'nullable', 'required_with:evidence_files', Rule::enum(VerificationEvidenceType::class)],
            'evidence_files' => ['bail', 'nullable', 'array', 'max:6'],
        ];
    }
}
