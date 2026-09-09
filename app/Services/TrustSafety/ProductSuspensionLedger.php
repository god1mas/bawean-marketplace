<?php

namespace App\Services\TrustSafety;

use App\Models\ModerationAction;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductSuspensionLedger
{
    public function active(Product $product): Builder
    {
        return ModerationAction::query()
            ->where('moderation_actions.product_id', $product->getKey())
            ->whereIn('moderation_actions.action', [
                ModerationAction::REPORT_PRODUCT_SUSPENDED,
                ModerationAction::PRODUCT_SUSPENDED,
            ])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('moderation_actions as direct_reversals')
                    ->whereColumn(
                        'direct_reversals.reverses_moderation_action_id',
                        'moderation_actions.id',
                    );
            })
            ->where(function (Builder $query): void {
                $query->where('moderation_actions.action', '!=', ModerationAction::REPORT_PRODUCT_SUSPENDED)
                    ->orWhereNotExists(function ($legacy): void {
                        $legacy->selectRaw('1')
                            ->from('moderation_actions as legacy_restorations')
                            ->whereColumn('legacy_restorations.product_id', 'moderation_actions.product_id')
                            ->whereColumn('legacy_restorations.report_id', 'moderation_actions.report_id')
                            ->where('legacy_restorations.action', ModerationAction::REPORT_PRODUCT_RESTORED)
                            ->whereColumn('legacy_restorations.id', '>', 'moderation_actions.id');
                    });
            });
    }

    public function activeForReport(Product $product, int $reportId): ?ModerationAction
    {
        return $this->active($product)
            ->where('action', ModerationAction::REPORT_PRODUCT_SUSPENDED)
            ->where('report_id', $reportId)
            ->latest('id')
            ->first();
    }

    public function latestGeneral(Product $product): ?ModerationAction
    {
        return $this->active($product)
            ->where('action', ModerationAction::PRODUCT_SUSPENDED)
            ->latest('id')
            ->first();
    }

    public function hasOther(Product $product, int $exceptActionId): bool
    {
        return $this->active($product)
            ->where('moderation_actions.id', '!=', $exceptActionId)
            ->exists();
    }
}
