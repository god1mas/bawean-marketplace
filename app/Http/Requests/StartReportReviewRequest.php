<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StartReportReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && Gate::forUser($this->user())->allows('access-admin');
    }

    public function rules(): array
    {
        return array_fill_keys($this->privilegedFields(), ['prohibited']);
    }

    /** @return list<string> */
    private function privilegedFields(): array
    {
        return ['status', 'priority', 'assigned_admin_id', 'reviewer_id', 'admin_id', 'actor_id',
            'resolved_at', 'reporter_user_id', 'reporter_ip_hash', 'resolution', 'admin_note',
            'product_id', 'seller_profile_id', 'evidence_path', 'disk', 'path', 'mime_type', 'size'];
    }
}
