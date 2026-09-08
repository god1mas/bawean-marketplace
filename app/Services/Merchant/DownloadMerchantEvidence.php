<?php

namespace App\Services\Merchant;

use App\Models\VerificationEvidence;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadMerchantEvidence
{
    public function response(VerificationEvidence $evidence): StreamedResponse
    {
        abort_unless(
            $evidence->disk === MerchantEvidenceStorage::DISK
                && str_starts_with($evidence->path, 'merchant-evidence/')
                && ! str_contains($evidence->path, '..')
                && ! str_contains($evidence->path, '\\')
                && Storage::disk($evidence->disk)->exists($evidence->path),
            404,
        );

        $mime = mime_content_type(Storage::disk($evidence->disk)->path($evidence->path));
        $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];

        abort_unless(in_array($mime, $allowedMimes, true) && $mime === $evidence->mime_type, 404);

        return Storage::disk($evidence->disk)->download(
            $evidence->path,
            $evidence->original_filename,
            ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff'],
        );
    }
}
