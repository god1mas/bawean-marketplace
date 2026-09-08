<?php

namespace App\Services\TrustSafety;

use App\Enums\ReportPriority;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Product;
use App\Models\Report;
use App\Models\ReportEvidence;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CreateReportService
{
    public function __construct(private ReportEvidenceStorage $storage) {}

    /** @param array<int, UploadedFile> $files */
    public function create(
        Product $product,
        ?User $reporter,
        ReportReason $reason,
        string $description,
        ?string $reporterContact,
        array $files = [],
    ): Report {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($product, $reporter, $reason, $description, $reporterContact, $files, &$storedPaths): Report {
                $report = new Report;
                $report->forceFill([
                    'report_number' => $this->uniqueNumber(),
                    'reporter_contact' => $reporter === null ? $reporterContact : null,
                    'reporter_ip_hash' => null,
                    'reason' => $reason,
                    'description' => $description,
                    'priority' => $reason === ReportReason::IllegalItem
                        ? ReportPriority::Urgent
                        : ReportPriority::Normal,
                    'status' => ReportStatus::Pending,
                ]);
                $report->reporter()->associate($reporter);
                $report->product()->associate($product);
                $report->save();

                foreach ($files as $file) {
                    $metadata = $this->storage->store($file, $report);
                    $storedPaths[] = $metadata['path'];
                    $evidence = new ReportEvidence;
                    $evidence->forceFill($metadata);
                    $evidence->report()->associate($report);
                    $evidence->save();
                }

                $history = new ReportStatusHistory;
                $history->forceFill([
                    'from_status' => null,
                    'to_status' => ReportStatus::Pending,
                    'note' => null,
                    'created_at' => now(),
                ]);
                $history->report()->associate($report);
                $history->actor()->associate($reporter);
                $history->save();

                return $report->load('evidences');
            });
        } catch (Throwable $exception) {
            $this->storage->delete($storedPaths);
            throw $exception;
        }
    }

    private function uniqueNumber(): string
    {
        do {
            $number = 'LB-'.now()->format('Y').'-'.Str::upper(Str::random(12));
        } while (Report::query()->where('report_number', $number)->exists());

        return $number;
    }
}
