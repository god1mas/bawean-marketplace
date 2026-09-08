<?php

namespace App\Services\TrustSafety;

use App\Enums\ReportStatus;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReportWorkflowService
{
    public function claim(Report $report, User $admin): Report
    {
        Gate::forUser($admin)->authorize('access-admin');

        return DB::transaction(function () use ($report, $admin): Report {
            $lockedReport = Report::query()->lockForUpdate()->findOrFail($report->getKey());

            if ($lockedReport->status === ReportStatus::Reviewing) {
                if ($lockedReport->assigned_admin_id === $admin->getKey()
                    && $lockedReport->hasConsistentWorkflowState()) {
                    return $lockedReport;
                }

                throw ValidationException::withMessages([
                    'report' => 'Laporan ini sudah diambil oleh admin lain atau tidak konsisten.',
                ]);
            }

            if (! $lockedReport->status->canTransitionTo(ReportStatus::Reviewing)
                || ! $lockedReport->hasConsistentWorkflowState()) {
                throw ValidationException::withMessages([
                    'report' => 'Laporan ini tidak dapat mulai ditinjau.',
                ]);
            }

            $lockedReport->forceFill([
                'status' => ReportStatus::Reviewing,
                'assigned_admin_id' => $admin->getKey(),
            ])->save();

            $history = new ReportStatusHistory;
            $history->forceFill([
                'from_status' => ReportStatus::Pending,
                'to_status' => ReportStatus::Reviewing,
                'note' => null,
                'created_at' => now(),
            ]);
            $history->report()->associate($lockedReport);
            $history->actor()->associate($admin);
            $history->save();

            $action = new ModerationAction;
            $action->forceFill([
                'action' => ModerationAction::REPORT_REVIEW_STARTED,
                'note' => 'Pemeriksaan laporan dimulai.',
                'metadata' => [
                    'report_status' => [
                        'from' => ReportStatus::Pending->value,
                        'to' => ReportStatus::Reviewing->value,
                    ],
                ],
                'created_at' => now(),
            ]);
            $action->admin()->associate($admin);
            $action->report()->associate($lockedReport);
            $action->save();

            return $lockedReport->refresh();
        });
    }

    public function resolve(Report $report, User $admin, string $resolution, ?string $adminNote): Report
    {
        return $this->decide($report, $admin, ReportStatus::Resolved, $resolution, $adminNote);
    }

    public function reject(Report $report, User $admin, string $reason, ?string $adminNote): Report
    {
        return $this->decide($report, $admin, ReportStatus::Rejected, $reason, $adminNote);
    }

    private function decide(
        Report $report,
        User $admin,
        ReportStatus $targetStatus,
        string $resolution,
        ?string $adminNote,
    ): Report {
        Gate::forUser($admin)->authorize('access-admin');

        return DB::transaction(function () use ($report, $admin, $targetStatus, $resolution, $adminNote): Report {
            $lockedReport = Report::query()->lockForUpdate()->findOrFail($report->getKey());

            if ($lockedReport->status === $targetStatus) {
                if ($lockedReport->assigned_admin_id === $admin->getKey()
                    && $lockedReport->hasConsistentWorkflowState()) {
                    return $lockedReport;
                }

                throw ValidationException::withMessages(['report' => 'Keputusan laporan tidak konsisten.']);
            }

            if (! $lockedReport->status->canTransitionTo($targetStatus)
                || $lockedReport->assigned_admin_id !== $admin->getKey()
                || ! $lockedReport->hasConsistentWorkflowState()) {
                throw ValidationException::withMessages([
                    'report' => 'Hanya pemeriksa yang tercatat dapat memutuskan laporan ini.',
                ]);
            }

            $lockedReport->forceFill([
                'status' => $targetStatus,
                'resolution' => trim($resolution),
                'admin_note' => filled($adminNote) ? trim((string) $adminNote) : null,
                'resolved_at' => now(),
            ])->save();

            $history = new ReportStatusHistory;
            $history->forceFill([
                'from_status' => ReportStatus::Reviewing,
                'to_status' => $targetStatus,
                'note' => null,
                'created_at' => now(),
            ]);
            $history->report()->associate($lockedReport);
            $history->actor()->associate($admin);
            $history->save();

            $action = new ModerationAction;
            $action->forceFill([
                'action' => $targetStatus === ReportStatus::Resolved
                    ? ModerationAction::REPORT_RESOLVED
                    : ModerationAction::REPORT_REJECTED,
                'note' => $lockedReport->admin_note ?? $lockedReport->resolution,
                'metadata' => [
                    'report_status' => [
                        'from' => ReportStatus::Reviewing->value,
                        'to' => $targetStatus->value,
                    ],
                ],
                'created_at' => now(),
            ]);
            $action->admin()->associate($admin);
            $action->report()->associate($lockedReport);
            $action->save();

            return $lockedReport->refresh();
        });
    }
}
