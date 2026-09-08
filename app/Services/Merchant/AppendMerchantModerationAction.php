<?php

namespace App\Services\Merchant;

use App\Models\ModerationAction;
use App\Models\User;
use App\Models\VerificationRequest;

class AppendMerchantModerationAction
{
    /** @param array<string, mixed> $metadata */
    public function record(
        User $admin,
        VerificationRequest $verificationRequest,
        string $action,
        string $note,
        array $metadata,
    ): ModerationAction {
        $moderationAction = new ModerationAction;
        $moderationAction->forceFill([
            'action' => $action,
            'note' => $note,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
        $moderationAction->admin()->associate($admin);
        $moderationAction->verificationRequest()->associate($verificationRequest);
        $moderationAction->sellerProfile()->associate($verificationRequest->seller_profile_id);
        $moderationAction->save();

        return $moderationAction;
    }
}
