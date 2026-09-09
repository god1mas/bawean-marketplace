<?php

namespace App\Models;

use App\Enums\SellerOperationalStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'display_name',
    'bio',
    'whatsapp_number',
    'district',
    'village',
    'address_text',
])]
class SellerProfile extends Model
{
    use SoftDeletes;

    protected $attributes = [
        'seller_type' => SellerType::Personal->value,
        'verification_status' => SellerVerificationStatus::Unverified->value,
        'operational_status' => SellerOperationalStatus::Active->value,
        'rating_average' => 0,
        'rating_count' => 0,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function contactClicks(): HasMany
    {
        return $this->hasMany(ContactClick::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class);
    }

    protected function casts(): array
    {
        return [
            'seller_type' => SellerType::class,
            'verification_status' => SellerVerificationStatus::class,
            'operational_status' => SellerOperationalStatus::class,
            'verified_at' => 'datetime',
            'rating_average' => 'decimal:2',
            'rating_count' => 'integer',
            'last_active_at' => 'datetime',
            'seller_policy_accepted_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }
}
