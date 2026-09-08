<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([])]
class ReportStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::creating(function (self $history): void {
            $isInitial = $history->from_status === null
                && $history->to_status === ReportStatus::Pending;
            $isAllowedTransition = $history->from_status instanceof ReportStatus
                && $history->to_status instanceof ReportStatus
                && $history->from_status->canTransitionTo($history->to_status);

            if (! $isInitial && ! $isAllowedTransition) {
                throw new LogicException('Transisi riwayat status laporan tidak valid.');
            }
        });

        static::updating(function (): never {
            throw new LogicException('Riwayat status laporan tidak dapat diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Riwayat status laporan tidak dapat dihapus.');
        });
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    protected function casts(): array
    {
        return [
            'from_status' => ReportStatus::class,
            'to_status' => ReportStatus::class,
        ];
    }
}
