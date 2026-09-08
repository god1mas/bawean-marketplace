<?php

namespace App\Services\TrustSafety;

use App\Models\ReportEvidence;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadReportEvidence
{
    public function response(ReportEvidence $evidence): StreamedResponse
    {
        $prefix = 'report-evidence/'.$evidence->report_id.'/';
        abort_unless(
            $evidence->disk === ReportEvidenceStorage::DISK
                && str_starts_with($evidence->path, $prefix)
                && ! str_contains($evidence->path, '..')
                && ! str_contains($evidence->path, '\\')
                && Storage::disk($evidence->disk)->exists($evidence->path),
            404,
        );

        $mime = mime_content_type(Storage::disk($evidence->disk)->path($evidence->path));
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)
            && $mime === $evidence->mime_type, 404);

        return Storage::disk($evidence->disk)->download(
            $evidence->path,
            $evidence->original_filename,
            ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff'],
        );
    }
}
