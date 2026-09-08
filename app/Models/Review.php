<?php

namespace App\Models;

use App\Enums\ReviewModerationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rating', 'comment', 'product_id'])]
class Review extends Model
{
    protected $attributes = [
        'moderation_status' => ReviewModerationStatus::Visible->value,
    ];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'moderation_status' => ReviewModerationStatus::class,
        ];
    }
}
