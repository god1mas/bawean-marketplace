<?php

namespace App\Http\Requests;

class SuspendReportedProductRequest extends StartReportReviewRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'confirmation' => ['required', 'accepted'],
            'seller_message' => ['required', 'string', 'min:10', 'max:600'],
            'moderation_status' => ['prohibited'],
            'action' => ['prohibited'],
            'before' => ['prohibited'],
            'after' => ['prohibited'],
        ];
    }
}
