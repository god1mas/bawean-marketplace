<?php

namespace App\Services\TrustSafety;

use App\Enums\ModerationReasonCode;
use App\Enums\SellerOperationalStatus;
use App\Models\ModerationAction;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SellerModerationService
{
    public function suspend(SellerProfile $seller, User $admin, ModerationReasonCode $reason, string $message, ?string $note): SellerProfile
    {
        Gate::forUser($admin)->authorize('moderate-platform');

        return DB::transaction(function () use ($seller, $admin, $reason, $message, $note): SellerProfile {
            $seller = SellerProfile::query()->lockForUpdate()->findOrFail($seller->getKey());
            if ($seller->operational_status === SellerOperationalStatus::Suspended) {
                return $seller;
            }

            $seller->operational_status = SellerOperationalStatus::Suspended;
            $seller->save();
            $this->record($seller, $admin, ModerationAction::SELLER_SUSPENDED, $reason, $message, $note, SellerOperationalStatus::Active, SellerOperationalStatus::Suspended);

            return $seller->refresh();
        });
    }

    public function restore(SellerProfile $seller, User $admin, ModerationReasonCode $reason, string $message, ?string $note): SellerProfile
    {
        Gate::forUser($admin)->authorize('moderate-platform');

        return DB::transaction(function () use ($seller, $admin, $reason, $message, $note): SellerProfile {
            $seller = SellerProfile::query()->lockForUpdate()->findOrFail($seller->getKey());
            if ($seller->operational_status === SellerOperationalStatus::Active) {
                return $seller;
            }

            $suspension = ModerationAction::query()
                ->where('seller_profile_id', $seller->getKey())
                ->where('action', ModerationAction::SELLER_SUSPENDED)
                ->whereNotExists(fn ($query) => $query->selectRaw('1')
                    ->from('moderation_actions as reversals')
                    ->whereColumn('reversals.reverses_moderation_action_id', 'moderation_actions.id'))
                ->latest('id')
                ->first();

            if ($suspension === null) {
                throw ValidationException::withMessages(['moderation' => 'Penangguhan penjual tidak memiliki audit aktif.']);
            }

            $seller->operational_status = SellerOperationalStatus::Active;
            $seller->save();
            $this->record($seller, $admin, ModerationAction::SELLER_RESTORED, $reason, $message, $note, SellerOperationalStatus::Suspended, SellerOperationalStatus::Active, $suspension);

            return $seller->refresh();
        });
    }

    private function record(SellerProfile $seller, User $admin, string $actionName, ModerationReasonCode $reason, string $message, ?string $note, SellerOperationalStatus $before, SellerOperationalStatus $after, ?ModerationAction $reverses = null): void
    {
        $action = new ModerationAction;
        $action->forceFill([
            'action' => $actionName,
            'reason_code' => $reason,
            'subject_message' => trim($message),
            'note' => filled($note) ? trim((string) $note) : 'Tindakan moderasi penjual dicatat.',
            'metadata' => ['operational_status' => ['from' => $before->value, 'to' => $after->value]],
            'created_at' => now(),
        ]);
        $action->admin()->associate($admin);
        $action->sellerProfile()->associate($seller);
        if ($reverses !== null) {
            $action->reversedAction()->associate($reverses);
        }
        $action->save();
    }
}
