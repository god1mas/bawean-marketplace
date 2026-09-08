<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Models\VerificationEvidence;

class VerificationEvidencePolicy
{
    public function view(User $user, VerificationEvidence $evidence): bool
    {
        $user = $user->fresh();

        if ($user === null || $user->trashed() || $user->status !== UserStatus::Active) {
            return false;
        }

        if ($user->role === UserRole::Admin) {
            return true;
        }

        $evidence->loadMissing('verificationRequest.sellerProfile:id,user_id');

        return $evidence->verificationRequest?->sellerProfile?->user_id === $user->getKey();
    }
}
