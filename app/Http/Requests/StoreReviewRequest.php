<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:600'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'reviewer_user_id' => ['prohibited'],
            'seller_profile_id' => ['prohibited'],
            'moderation_status' => ['prohibited'],
        ];
    }
}
