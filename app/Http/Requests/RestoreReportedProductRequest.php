<?php

namespace App\Http\Requests;

class RestoreReportedProductRequest extends StartReportReviewRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'confirmation' => ['required', 'accepted'],
            'restoration_note' => ['required', 'string', 'min:10', 'max:600'],
            'moderation_status' => ['prohibited'],
            'action' => ['prohibited'],
            'before' => ['prohibited'],
            'after' => ['prohibited'],
        ];
    }
}
