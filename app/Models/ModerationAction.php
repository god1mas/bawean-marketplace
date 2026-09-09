<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([])]
class ModerationAction extends Model
{
    public const REPORT_REVIEW_STARTED = 'report_review_started';

    public const REPORT_RESOLVED = 'report_resolved';

    public const REPORT_REJECTED = 'report_rejected';

    public const REPORT_PRODUCT_SUSPENDED = 'report_product_suspended';

    public const REPORT_PRODUCT_RESTORED = 'report_product_restored';

    public const MERCHANT_REVIEW_STARTED = 'merchant_review_started';

    public const MERCHANT_APPROVED = 'merchant_approved';

    public const MERCHANT_REVISION_REQUESTED = 'merchant_revision_requested';

    public const MERCHANT_REJECTED = 'merchant_rejected';

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Audit tindakan moderasi tidak dapat diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Audit tindakan moderasi tidak dapat dihapus.');
        });
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function verificationRequest(): BelongsTo
    {
        return $this->belongsTo(VerificationRequest::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }
}
