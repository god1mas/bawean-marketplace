<?php

namespace App\Http\Requests;

use App\Enums\ReportReason;
use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user === null || ($user->status === UserStatus::Active && ! $user->trashed());
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'reporter_contact' => [Rule::prohibitedIf($this->user() !== null), 'nullable', 'string', 'max:150'],
            'challenge_answer' => [Rule::requiredIf($this->user() === null), 'nullable', 'integer'],
            'report_accuracy' => ['accepted'],
            'evidence_files' => ['nullable', 'array', 'max:3'],
            'evidence_files.*' => [
                'bail',
                'required',
                File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(5 * 1024),
                'mimetypes:image/jpeg,image/png,application/pdf',
            ],
            'reporter_user_id' => ['prohibited'],
            'reporter_ip_hash' => ['prohibited'],
            'product_id' => ['prohibited'],
            'seller_profile_id' => ['prohibited'],
            'evidence_path' => ['prohibited'],
            'report_number' => ['prohibited'],
            'priority' => ['prohibited'],
            'status' => ['prohibited'],
            'assigned_admin_id' => ['prohibited'],
            'resolution' => ['prohibited'],
            'admin_note' => ['prohibited'],
            'resolved_at' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->user() === null && $this->input('reason') !== ReportReason::IllegalItem->value) {
                $validator->errors()->add('reason', 'Tamu hanya dapat melaporkan barang ilegal atau berbahaya.');
            }

            if ($this->user() !== null || $validator->errors()->has('challenge_answer')) {
                return;
            }

            $expected = $this->session()->pull('guest_report_challenge');
            $actual = hash('sha256', (string) $this->input('challenge_answer'));

            if (! is_string($expected) || ! hash_equals($expected, $actual)) {
                $validator->errors()->add('challenge_answer', 'Jawaban verifikasi tidak tepat. Coba lagi.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'description.min' => 'Jelaskan masalah dengan minimal 20 karakter.',
            'description.max' => 'Penjelasan maksimal 2.000 karakter.',
            'report_accuracy.accepted' => 'Konfirmasi bahwa laporan dibuat berdasarkan informasi yang Anda ketahui.',
            'evidence_files.max' => 'Maksimal tiga file bukti untuk satu laporan.',
            'evidence_files.*.mimes' => 'Bukti harus berupa JPEG, PNG, atau PDF yang valid.',
            'evidence_files.*.mimetypes' => 'Isi bukti harus berupa JPEG, PNG, atau PDF yang valid.',
            'evidence_files.*.max' => 'Ukuran setiap bukti maksimal 5 MB.',
        ];
    }
}
