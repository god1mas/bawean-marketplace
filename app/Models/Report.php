<?php

namespace App\Models;

use App\Enums\ReportPriority;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([])]
class Report extends Model
{
    protected $attributes = [
        'priority' => ReportPriority::Normal->value,
        'status' => ReportStatus::Pending->value,
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ReportStatusHistory::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(ReportEvidence::class);
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class);
    }

    public function hasExactlyOneTarget(): bool
    {
        return ($this->product_id !== null) !== ($this->seller_profile_id !== null);
    }

    public function hasConsistentWorkflowState(): bool
    {
        if (! $this->hasExactlyOneTarget()) {
            return false;
        }

        return match ($this->status) {
            ReportStatus::Pending => $this->assigned_admin_id === null
                && $this->resolution === null
                && $this->admin_note === null
                && $this->resolved_at === null,
            ReportStatus::Reviewing => $this->assigned_admin_id !== null
                && $this->resolution === null
                && $this->resolved_at === null,
            ReportStatus::Resolved, ReportStatus::Rejected => $this->assigned_admin_id !== null
                && $this->resolved_at !== null
                && is_string($this->resolution)
                && trim($this->resolution) !== '',
        };
    }

    protected function casts(): array
    {
        return [
            'reason' => ReportReason::class,
            'priority' => ReportPriority::class,
            'status' => ReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }
}
