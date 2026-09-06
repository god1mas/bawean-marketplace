<?php

namespace App\Services\Identity;

use Carbon\CarbonInterface;

interface PasswordRecoveryNotifier
{
    /** Implementations must never log the phone or plaintext token. */
    public function send(#[\SensitiveParameter] string $phone, #[\SensitiveParameter] string $token, CarbonInterface $expiresAt): bool;
}
