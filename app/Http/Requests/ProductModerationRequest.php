<?php

namespace App\Http\Requests;

use App\Enums\ModerationReasonCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductModerationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('moderate-platform') === true;
    }

    public function rules(): array
    {
        return [
            'reason_code' => ['required', Rule::enum(ModerationReasonCode::class)],
            'subject_message' => ['required', 'string', 'max:600'],
            'note' => ['nullable', 'string', 'max:2000'],
            'confirmation' => ['accepted'],
        ];
    }
}
