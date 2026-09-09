<?php

namespace App\Models;

use App\Enums\ModerationAppealStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reason'])]
class ModerationAppeal extends Model
{
    protected $attributes = ['status' => ModerationAppealStatus::Pending->value];

    public function moderationAction(): BelongsTo
    {
        return $this->belongsTo(ModerationAction::class);
    }

    public function appellant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'appellant_user_id');
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    protected function casts(): array
    {
        return [
            'status' => ModerationAppealStatus::class,
            'resolved_at' => 'datetime',
        ];
    }
}
