<?php

namespace App\Services\TrustSafety;

use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportStatus;
use App\Models\ModerationAction;
use App\Models\Product;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReportProductModerationService
{
    public function suspend(Report $report, User $admin, string $sellerMessage): Product
    {
        Gate::forUser($admin)->authorize('access-admin');

        return DB::transaction(function () use ($report, $admin, $sellerMessage): Product {
            $report = $this->lockedAssignedProductReport($report, $admin, [ReportStatus::Reviewing]);
            $product = Product::query()->lockForUpdate()->findOrFail($report->product_id);

            $previousSuspension = $this->suspensionFor($product, $report);
            if ($previousSuspension !== null) {
                return $product;
            }

            if ($this->wasSuspended($product, $report)) {
                return $product;
            }

            if ($product->moderation_status === ProductModerationStatus::Suspended
                && ! $this->hasActiveReportSuspension($product)) {
                throw ValidationException::withMessages([
                    'product_action' => 'Produk ditangguhkan oleh kondisi moderasi lain.',
                ]);
            }

            if (! in_array($product->moderation_status, [ProductModerationStatus::None, ProductModerationStatus::Suspended], true)) {
                throw ValidationException::withMessages([
                    'product_action' => 'Status moderasi produk tidak mendukung penangguhan laporan.',
                ]);
            }

            $before = $product->moderation_status;
            if ($before !== ProductModerationStatus::Suspended) {
                $product->moderation_status = ProductModerationStatus::Suspended;
                $product->save();
            }

            $this->record(
                ModerationAction::REPORT_PRODUCT_SUSPENDED,
                $report,
                $product,
                $admin,
                trim($sellerMessage),
                $before,
                ProductModerationStatus::Suspended,
            );

            return $product->refresh();
        });
    }

    public function restore(Report $report, User $admin, string $note): Product
    {
        Gate::forUser($admin)->authorize('access-admin');

        return DB::transaction(function () use ($report, $admin, $note): Product {
            $report = $this->lockedAssignedProductReport(
                $report,
                $admin,
                [ReportStatus::Reviewing, ReportStatus::Resolved],
            );
            $product = Product::query()->lockForUpdate()->findOrFail($report->product_id);
            $suspension = $this->suspensionFor($product, $report);

            if ($suspension === null) {
                if ($this->wasRestored($product, $report)) {
                    return $product;
                }

                throw ValidationException::withMessages([
                    'product_action' => 'Laporan ini tidak memiliki penangguhan produk yang aktif.',
                ]);
            }

            if ($product->moderation_status !== ProductModerationStatus::Suspended
                || in_array($product->status, [ProductStatus::Sold, ProductStatus::Expired, ProductStatus::Archived], true)) {
                throw ValidationException::withMessages([
                    'product_action' => 'Produk belum memenuhi syarat untuk dipulihkan.',
                ]);
            }

            $this->record(
                ModerationAction::REPORT_PRODUCT_RESTORED,
                $report,
                $product,
                $admin,
                trim($note),
                ProductModerationStatus::Suspended,
                ProductModerationStatus::Suspended,
            );

            if (! $this->hasActiveReportSuspension($product)) {
                $product->moderation_status = ProductModerationStatus::None;
                $product->save();

                $restoration = ModerationAction::query()
                    ->where('product_id', $product->id)
                    ->where('report_id', $report->id)
                    ->where('action', ModerationAction::REPORT_PRODUCT_RESTORED)
                    ->latest('id')
                    ->firstOrFail();
                $restoration->forceFill([
                    'metadata' => [
                        'moderation_status' => [
                            'from' => ProductModerationStatus::Suspended->value,
                            'to' => ProductModerationStatus::None->value,
                        ],
                    ],
                ])->save();
            }

            return $product->refresh();
        });
    }

    /**
     * @param  list<ReportStatus>  $allowedStatuses
     */
    private function lockedAssignedProductReport(Report $report, User $admin, array $allowedStatuses): Report
    {
        $report = Report::query()->lockForUpdate()->findOrFail($report->id);

        if ($report->product_id === null
            || $report->seller_profile_id !== null
            || $report->assigned_admin_id !== $admin->id
            || ! in_array($report->status, $allowedStatuses, true)
            || ! $report->hasConsistentWorkflowState()) {
            throw ValidationException::withMessages([
                'product_action' => 'Hanya pemeriksa laporan produk ini yang dapat menjalankan tindakan.',
            ]);
        }

        return $report;
    }

    private function suspensionFor(Product $product, Report $report): ?ModerationAction
    {
        return $this->activeSuspensions($product)
            ->where('report_id', $report->id)
            ->first();
    }

    private function hasActiveReportSuspension(Product $product): bool
    {
        return $this->activeSuspensions($product)->exists();
    }

    private function activeSuspensions(Product $product): Builder
    {
        return ModerationAction::query()
            ->where('moderation_actions.product_id', $product->id)
            ->where('moderation_actions.action', ModerationAction::REPORT_PRODUCT_SUSPENDED)
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('moderation_actions as restorations')
                    ->whereColumn('restorations.product_id', 'moderation_actions.product_id')
                    ->whereColumn('restorations.report_id', 'moderation_actions.report_id')
                    ->where('restorations.action', ModerationAction::REPORT_PRODUCT_RESTORED)
                    ->whereColumn('restorations.id', '>', 'moderation_actions.id');
            });
    }

    private function wasRestored(Product $product, Report $report): bool
    {
        return ModerationAction::query()
            ->where('product_id', $product->id)
            ->where('report_id', $report->id)
            ->where('action', ModerationAction::REPORT_PRODUCT_RESTORED)
            ->exists();
    }

    private function wasSuspended(Product $product, Report $report): bool
    {
        return ModerationAction::query()
            ->where('product_id', $product->id)
            ->where('report_id', $report->id)
            ->where('action', ModerationAction::REPORT_PRODUCT_SUSPENDED)
            ->exists();
    }

    private function record(
        string $actionName,
        Report $report,
        Product $product,
        User $admin,
        string $note,
        ProductModerationStatus $before,
        ProductModerationStatus $after,
    ): void {
        $action = new ModerationAction;
        $action->forceFill([
            'action' => $actionName,
            'note' => $note,
            'metadata' => [
                'moderation_status' => [
                    'from' => $before->value,
                    'to' => $after->value,
                ],
            ],
            'created_at' => now(),
        ]);
        $action->admin()->associate($admin);
        $action->report()->associate($report);
        $action->product()->associate($product);
        $action->save();
    }
}
