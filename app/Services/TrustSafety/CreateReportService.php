<?php

namespace App\Services\TrustSafety;

use App\Enums\ReportPriority;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Product;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateReportService
{
    public function create(
        Product $product,
        ?User $reporter,
        ReportReason $reason,
        string $description,
        ?string $reporterContact,
    ): Report {
        return DB::transaction(function () use ($product, $reporter, $reason, $description, $reporterContact): Report {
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

            return $report;
        });
    }

    private function uniqueNumber(): string
    {
        do {
            $number = 'LB-'.now()->format('Y').'-'.Str::upper(Str::random(12));
        } while (Report::query()->where('report_number', $number)->exists());

        return $number;
    }
}
