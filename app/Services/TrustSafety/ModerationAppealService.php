<?php

namespace App\Services\TrustSafety;

use App\Enums\ModerationAppealStatus;
use App\Enums\ProductModerationStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserStatus;
use App\Models\ModerationAction;
use App\Models\ModerationAppeal;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ModerationAppealService
{
    private const SELF_SERVICE_ACTIONS = [
        ModerationAction::PRODUCT_REVISION_REQUIRED,
        ModerationAction::PRODUCT_SUSPENDED,
        ModerationAction::PRODUCT_REJECTED,
        ModerationAction::SELLER_SUSPENDED,
        ModerationAction::MERCHANT_VERIFICATION_REVOKED,
    ];

    private const ACCOUNT_ACTIONS = [ModerationAction::ACCOUNT_SUSPENDED, ModerationAction::ACCOUNT_BLOCKED];

    public function __construct(private ProductSuspensionLedger $productSuspensions) {}

    public function submitSelf(ModerationAction $action, User $appellant, string $reason): ModerationAppeal
    {
        if (! in_array($action->action, self::SELF_SERVICE_ACTIONS, true) || $this->ownerId($action) !== $appellant->id) {
            throw ValidationException::withMessages(['appeal' => 'Tindakan ini tidak dapat Anda banding.']);
        }

        return $this->create($action, $appellant, $reason);
    }

    public function submitForAccount(ModerationAction $action, User $operator, string $reason): ModerationAppeal
    {
        Gate::forUser($operator)->authorize('moderate-platform');
        if (! in_array($action->action, self::ACCOUNT_ACTIONS, true) || $action->user_id === null) {
            throw ValidationException::withMessages(['appeal' => 'Tindakan ini bukan enforcement akun yang dapat dicatat operator.']);
        }

        return $this->create($action, $action->user, $reason);
    }

    public function claim(ModerationAppeal $appeal, User $admin): ModerationAppeal
    {
        Gate::forUser($admin)->authorize('moderate-platform');

        return DB::transaction(function () use ($appeal, $admin): ModerationAppeal {
            $appeal = ModerationAppeal::query()->lockForUpdate()->findOrFail($appeal->id);
            if ($appeal->status === ModerationAppealStatus::Reviewing && $appeal->assigned_admin_id === $admin->id) {
                return $appeal;
            }
            if ($appeal->status !== ModerationAppealStatus::Pending || $appeal->assigned_admin_id !== null) {
                throw ValidationException::withMessages(['appeal' => 'Banding sudah ditangani pemeriksa lain.']);
            }
            $originalActor = $appeal->moderationAction()->value('admin_user_id');
            if ($originalActor === $admin->id && User::query()->whereKeyNot($admin->id)->where('role', 'admin')
                ->where('status', UserStatus::Active)->whereNotNull('admin_level')->exists()) {
                throw ValidationException::withMessages(['appeal' => 'Banding sebaiknya diperiksa admin lain yang tersedia.']);
            }
            $appeal->forceFill(['status' => ModerationAppealStatus::Reviewing, 'assigned_admin_id' => $admin->id])->save();
            $this->audit($appeal, $admin, ModerationAction::APPEAL_REVIEW_STARTED, 'Peninjauan banding dimulai.', false);

            return $appeal->refresh();
        });
    }

    public function uphold(ModerationAppeal $appeal, User $admin, string $decision): ModerationAppeal
    {
        return $this->decide($appeal, $admin, ModerationAppealStatus::Upheld, $decision);
    }

    public function overturn(ModerationAppeal $appeal, User $admin, string $decision): ModerationAppeal
    {
        return $this->decide($appeal, $admin, ModerationAppealStatus::Overturned, $decision);
    }

    private function create(ModerationAction $action, User $appellant, string $reason): ModerationAppeal
    {
        if (! $action->hasExactlyOnePrimaryTarget()
            || ModerationAction::query()->where('reverses_moderation_action_id', $action->id)->exists()) {
            throw ValidationException::withMessages(['appeal' => 'Tindakan ini tidak memenuhi syarat banding.']);
        }

        return DB::transaction(function () use ($action, $appellant, $reason): ModerationAppeal {
            $existing = ModerationAppeal::query()->where('moderation_action_id', $action->id)->first();
            if ($existing) {
                return $existing;
            }
            $appeal = new ModerationAppeal(['reason' => trim($reason)]);
            $appeal->moderationAction()->associate($action);
            $appeal->appellant()->associate($appellant);
            $appeal->save();

            return $appeal;
        });
    }

    private function decide(ModerationAppeal $appeal, User $admin, ModerationAppealStatus $decision, string $note): ModerationAppeal
    {
        Gate::forUser($admin)->authorize('moderate-platform');

        return DB::transaction(function () use ($appeal, $admin, $decision, $note): ModerationAppeal {
            $appeal = ModerationAppeal::query()->with('moderationAction')->lockForUpdate()->findOrFail($appeal->id);
            if ($appeal->status === $decision) {
                return $appeal;
            }
            if ($appeal->status !== ModerationAppealStatus::Reviewing || $appeal->assigned_admin_id !== $admin->id) {
                throw ValidationException::withMessages(['appeal' => 'Hanya pemeriksa banding ini yang dapat memberi keputusan.']);
            }
            if ($decision === ModerationAppealStatus::Overturned) {
                $this->applySafeOverturn($appeal->moderationAction, $admin);
            }
            $appeal->forceFill(['status' => $decision, 'decision_note' => trim($note), 'resolved_at' => now()])->save();
            $this->audit($appeal, $admin, $decision === ModerationAppealStatus::Upheld ? ModerationAction::APPEAL_UPHELD : ModerationAction::APPEAL_OVERTURNED, trim($note), $decision === ModerationAppealStatus::Overturned);

            return $appeal->refresh();
        });
    }

    private function applySafeOverturn(ModerationAction $action, User $admin): void
    {
        if (ModerationAction::query()->where('reverses_moderation_action_id', $action->id)->exists()) {
            throw ValidationException::withMessages(['appeal' => 'Enforcement ini sudah dibalik.']);
        }
        if ($action->action === ModerationAction::ACCOUNT_BLOCKED) {
            Gate::forUser($admin)->authorize('access-super-admin');
        }
        if ($action->product_id) {
            $product = Product::query()->lockForUpdate()->findOrFail($action->product_id);
            $expected = match ($action->action) {
                ModerationAction::PRODUCT_REVISION_REQUIRED => ProductModerationStatus::RevisionRequired,
                ModerationAction::PRODUCT_SUSPENDED => ProductModerationStatus::Suspended,
                ModerationAction::PRODUCT_REJECTED => ProductModerationStatus::Rejected,
                default => null,
            };
            if ($expected === null || $product->moderation_status !== $expected) {
                $this->stale();
            }
            $product->moderation_status = $expected === ProductModerationStatus::Rejected
                ? ProductModerationStatus::RevisionRequired
                : ($expected === ProductModerationStatus::Suspended && $this->productSuspensions->hasOther($product, $action->id)
                    ? ProductModerationStatus::Suspended : ProductModerationStatus::None);
            $product->save();
        } elseif ($action->seller_profile_id) {
            $seller = SellerProfile::query()->lockForUpdate()->findOrFail($action->seller_profile_id);
            if ($action->action === ModerationAction::SELLER_SUSPENDED) {
                if ($seller->operational_status->value !== 'suspended') {
                    $this->stale();
                }
                $seller->operational_status = 'active';
            } elseif ($action->action === ModerationAction::MERCHANT_VERIFICATION_REVOKED) {
                if ($seller->seller_type !== SellerType::Merchant || $seller->verification_status !== SellerVerificationStatus::Unverified) {
                    $this->stale();
                }
                $seller->verification_status = SellerVerificationStatus::Verified;
            } else {
                $this->stale();
            }
            $seller->save();
        } elseif ($action->user_id) {
            $user = User::query()->lockForUpdate()->findOrFail($action->user_id);
            $expected = $action->action === ModerationAction::ACCOUNT_BLOCKED ? UserStatus::Blocked : UserStatus::Suspended;
            if ($user->status !== $expected) {
                $this->stale();
            }
            $user->status = UserStatus::Active;
            $user->save();
        } else {
            $this->stale();
        }
    }

    private function audit(ModerationAppeal $appeal, User $admin, string $actionName, string $note, bool $reverses): void
    {
        $original = $appeal->moderationAction;
        $record = new ModerationAction;
        $record->forceFill(['action' => $actionName, 'note' => $note, 'metadata' => ['appeal_id' => $appeal->id], 'created_at' => now()]);
        $record->admin()->associate($admin);
        $record->product_id = $original->product_id;
        $record->seller_profile_id = $original->seller_profile_id;
        $record->user_id = $original->user_id;
        if ($reverses) {
            $record->reversedAction()->associate($original);
        }
        $record->save();
    }

    private function ownerId(ModerationAction $action): ?int
    {
        return match (true) {
            $action->product_id !== null => $action->product?->sellerProfile?->user_id,
            $action->seller_profile_id !== null => $action->sellerProfile?->user_id,
            default => null,
        };
    }

    private function stale(): never
    {
        throw ValidationException::withMessages(['appeal' => 'Enforcement telah berubah dan tidak dapat dibatalkan otomatis.']);
    }
}
