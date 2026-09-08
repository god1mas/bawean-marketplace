<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ReportEvidence;
use App\Models\User;

class ReportEvidencePolicy
{
    public function view(User $user, ReportEvidence $evidence): bool
    {
        $user = $user->fresh();

        if ($user === null || $user->trashed() || $user->status !== UserStatus::Active) {
            return false;
        }

        if ($user->role === UserRole::Admin) {
            return true;
        }

        $evidence->loadMissing('report:id,reporter_user_id');

        return $evidence->report?->reporter_user_id === $user->getKey();
    }
}
