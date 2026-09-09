<?php

namespace App\Services\Merchant;

use App\Enums\ModerationReasonCode;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Models\ModerationAction;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RevokeMerchantVerification
{
    public function execute(SellerProfile $seller, User $admin, ModerationReasonCode $reason, string $message, ?string $note): SellerProfile
    {
        Gate::forUser($admin)->authorize('moderate-platform');

        return DB::transaction(function () use ($seller, $admin, $reason, $message, $note): SellerProfile {
            $seller = SellerProfile::query()->lockForUpdate()->findOrFail($seller->getKey());
            if ($seller->verification_status === SellerVerificationStatus::Unverified) {
                return $seller;
            }
            if ($seller->seller_type !== SellerType::Merchant || $seller->verification_status !== SellerVerificationStatus::Verified) {
                throw ValidationException::withMessages(['verification' => 'Verifikasi merchant tidak dapat dicabut pada status ini.']);
            }
            $seller->verification_status = SellerVerificationStatus::Unverified;
            $seller->save();

            $record = new ModerationAction;
            $record->forceFill(['action' => ModerationAction::MERCHANT_VERIFICATION_REVOKED, 'reason_code' => $reason,
                'subject_message' => trim($message), 'note' => filled($note) ? trim((string) $note) : 'Verifikasi merchant dicabut.',
                'metadata' => ['verification_status' => ['from' => 'verified', 'to' => 'unverified']], 'created_at' => now()]);
            $record->admin()->associate($admin);
            $record->sellerProfile()->associate($seller);
            $record->save();

            return $seller->refresh();
        });
    }
}
