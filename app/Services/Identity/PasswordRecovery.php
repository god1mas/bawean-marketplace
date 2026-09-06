<?php

namespace App\Services\Identity;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordRecovery
{
    public function __construct(private PasswordRecoveryNotifier $notifier) {}

    public function request(#[\SensitiveParameter] string $phone): void
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expiresAt = now()->addMinutes(config('recovery.expire_minutes'));
        $userId = DB::transaction(function () use ($phone, $hash, $expiresAt) {
            $user = User::where('phone', $phone)->lockForUpdate()->first();
            if (! $this->eligible($user)) {
                return null;
            }

            DB::table('password_recovery_challenges')->updateOrInsert(['user_id' => $user->id], [
                'phone' => $phone, 'token_hash' => $hash, 'expires_at' => $expiresAt, 'created_at' => now(),
            ]);

            return $user->id;
        });

        if ($userId === null) {
            return;
        }

        try {
            $sent = $this->notifier->send($phone, $token, $expiresAt);
        } catch (\Throwable) {
            // Adapter failures must not expose credentials or account existence.
            $sent = false;
        }

        if (! $sent) {
            DB::table('password_recovery_challenges')->where('user_id', $userId)->where('token_hash', $hash)->delete();
        }
    }

    public function reset(#[\SensitiveParameter] string $phone, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): bool
    {
        return DB::transaction(function () use ($phone, $token, $password): bool {
            // Same lock order as request: serialize issuance and consumption per account.
            $user = User::where('phone', $phone)->lockForUpdate()->first();
            if (! $this->eligible($user)) {
                return false;
            }
            $challenge = DB::table('password_recovery_challenges')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($challenge === null || $challenge->phone !== $phone
                || now()->greaterThanOrEqualTo($challenge->expires_at)
                || ! hash_equals($challenge->token_hash, hash('sha256', $token))) {
                return false;
            }

            $user->password = Hash::make($password);
            $user->remember_token = Str::random(60);
            $user->save();
            DB::table('password_recovery_challenges')->where('user_id', $user->id)->delete();
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();

            return true;
        });
    }

    private function eligible(?User $user): bool
    {
        return $user !== null && $user->status === UserStatus::Active && $user->phone_verified_at !== null;
    }
}
