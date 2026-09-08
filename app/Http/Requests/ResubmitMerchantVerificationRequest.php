<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResubmitMerchantVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->sellerProfile !== null;
    }

    public function rules(): array
    {
        return [
            'resubmit_confirmation' => ['required', 'accepted'],
            ...array_fill_keys([
                'status', 'seller_profile_id', 'active_seller_profile_id', 'reviewed_by',
                'reviewed_at', 'reviewing_at', 'admin_note', 'verified_by', 'verified_at',
                'seller_type', 'verification_status', 'actor_id', 'admin_id', 'disk', 'path',
            ], ['prohibited']),
        ];
    }
}
