<?php

namespace App\Models;

use App\Enums\VerificationRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'business_name',
    'owner_name',
    'business_category',
    'business_description',
    'business_number',
    'district',
    'village',
    'address',
    'whatsapp_number',
])]
class VerificationRequest extends Model
{
    protected $attributes = [
        'status' => VerificationRequestStatus::Pending->value,
    ];

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function activeSellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'active_seller_profile_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(VerificationEvidence::class);
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class);
    }

    protected function casts(): array
    {
        return [
            'status' => VerificationRequestStatus::class,
            'submitted_at' => 'datetime',
            'reviewing_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }
}
