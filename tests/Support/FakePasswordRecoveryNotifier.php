<?php

namespace Tests\Support;

use App\Services\Identity\PasswordRecoveryNotifier;
use Carbon\CarbonInterface;

class FakePasswordRecoveryNotifier implements PasswordRecoveryNotifier
{
    public array $deliveries = [];

    public function send(#[\SensitiveParameter] string $phone, #[\SensitiveParameter] string $token, CarbonInterface $expiresAt): bool
    {
        $this->deliveries[] = compact('phone', 'token', 'expiresAt');

        return true;
    }
}
