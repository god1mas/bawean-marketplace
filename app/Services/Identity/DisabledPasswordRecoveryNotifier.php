<?php

namespace App\Services\Identity;

use Carbon\CarbonInterface;

class DisabledPasswordRecoveryNotifier implements PasswordRecoveryNotifier
{
    public function send(#[\SensitiveParameter] string $phone, #[\SensitiveParameter] string $token, CarbonInterface $expiresAt): bool
    {
        // Delivery remains disabled until an approved adapter is bound.
        return false;
    }
}
