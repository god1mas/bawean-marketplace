<?php

namespace App\Http\Requests;

class ResolveReportRequest extends StartReportReviewRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'confirmation' => ['required', 'accepted'],
            'resolution' => ['required', 'string', 'min:10', 'max:1000'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
