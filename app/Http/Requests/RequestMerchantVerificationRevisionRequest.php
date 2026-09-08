<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RequestMerchantVerificationRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && Gate::forUser($this->user())->allows('access-admin');
    }

    public function rules(): array
    {
        return [
            'revision_confirmation' => ['required', 'accepted'],
            'revision_reason' => ['required', 'string', 'max:600'],
            ...array_fill_keys([
                'status', 'reviewed_by', 'reviewed_at', 'verified_by', 'admin_id', 'actor_id',
                'seller_type', 'verification_status', 'verified_at', 'seller_profile_id',
                'active_seller_profile_id', 'admin_note', 'disk', 'path',
            ], ['prohibited']),
        ];
    }
}
