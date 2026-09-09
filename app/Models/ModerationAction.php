<?php

namespace App\Models;

use App\Enums\ModerationReasonCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

#[Fillable([])]
class ModerationAction extends Model
{
    public const REPORT_REVIEW_STARTED = 'report_review_started';

    public const REPORT_RESOLVED = 'report_resolved';

    public const REPORT_REJECTED = 'report_rejected';

    public const REPORT_PRODUCT_SUSPENDED = 'report_product_suspended';

    public const REPORT_PRODUCT_RESTORED = 'report_product_restored';

    public const PRODUCT_REVISION_REQUIRED = 'product_revision_required';

    public const PRODUCT_REVIEW_STARTED = 'product_review_started';

    public const PRODUCT_REVIEW_CLEARED = 'product_review_cleared';

    public const PRODUCT_SUSPENDED = 'product_suspended';

    public const PRODUCT_RESTORED = 'product_restored';

    public const PRODUCT_REJECTED = 'product_rejected';

    public const PRODUCT_REOPENED = 'product_reopened';

    public const SELLER_SUSPENDED = 'seller_suspended';

    public const SELLER_RESTORED = 'seller_restored';

    public const ACCOUNT_SUSPENDED = 'account_suspended';

    public const ACCOUNT_RESTORED = 'account_restored';

    public const ACCOUNT_BLOCKED = 'account_blocked';

    public const ACCOUNT_UNBLOCKED = 'account_unblocked';

    public const MERCHANT_VERIFICATION_REVOKED = 'merchant_verification_revoked';

    public const MERCHANT_VERIFICATION_RESTORED = 'merchant_verification_restored';

    public const APPEAL_REVIEW_STARTED = 'appeal_review_started';

    public const APPEAL_UPHELD = 'appeal_upheld';

    public const APPEAL_OVERTURNED = 'appeal_overturned';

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function reversedAction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_moderation_action_id');
    }

    public function appeal(): HasOne
    {
        return $this->hasOne(ModerationAppeal::class);
    }

    public function hasExactlyOnePrimaryTarget(): bool
    {
        return collect([$this->product_id, $this->seller_profile_id, $this->user_id])
            ->filter(fn ($id) => $id !== null)
            ->count() === 1;
    }

    protected function casts(): array
    {
        return [
            'reason_code' => ModerationReasonCode::class,
            'metadata' => 'array',
        ];
    }
}
