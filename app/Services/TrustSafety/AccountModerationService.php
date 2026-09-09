<?php

namespace App\Services\TrustSafety;

use App\Enums\AdminLevel;
use App\Enums\ModerationReasonCode;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AccountModerationService
{
    public function suspend(User $target, User $actor, ModerationReasonCode $reason, string $message, ?string $note): User
    {
        return $this->transition($target, $actor, UserStatus::Suspended, [UserStatus::Active], ModerationAction::ACCOUNT_SUSPENDED, $reason, $message, $note);
    }

    public function restore(User $target, User $actor, ModerationReasonCode $reason, string $message, ?string $note): User
    {
        return $this->transition($target, $actor, UserStatus::Active, [UserStatus::Suspended], ModerationAction::ACCOUNT_RESTORED, $reason, $message, $note, ModerationAction::ACCOUNT_SUSPENDED);
    }

    public function block(User $target, User $actor, ModerationReasonCode $reason, string $message, ?string $note): User
    {
        Gate::forUser($actor)->authorize('access-super-admin');

        return $this->transition($target, $actor, UserStatus::Blocked, [UserStatus::Active, UserStatus::Suspended], ModerationAction::ACCOUNT_BLOCKED, $reason, $message, $note);
    }

    public function unblock(User $target, User $actor, ModerationReasonCode $reason, string $message, ?string $note): User
    {
        Gate::forUser($actor)->authorize('access-super-admin');

        return $this->transition($target, $actor, UserStatus::Active, [UserStatus::Blocked], ModerationAction::ACCOUNT_UNBLOCKED, $reason, $message, $note, ModerationAction::ACCOUNT_BLOCKED);
    }

    /** @param list<UserStatus> $from */
    private function transition(User $target, User $actor, UserStatus $to, array $from, string $action, ModerationReasonCode $reason, string $message, ?string $note, ?string $reversesAction = null): User
    {
        Gate::forUser($actor)->authorize('moderate-platform');

        return DB::transaction(function () use ($target, $actor, $to, $from, $action, $reason, $message, $note, $reversesAction): User {
            $target = User::withTrashed()->lockForUpdate()->findOrFail($target->getKey());
            $actor = User::query()->lockForUpdate()->findOrFail($actor->getKey());
            $this->authorizeTarget($target, $actor, $to);

            if ($target->status === $to) {
                return $target;
            }
            if (! in_array($target->status, $from, true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status akun tidak diizinkan.']);
            }

            $before = $target->status;
            $reversed = $reversesAction ? $this->activeAction($target, $reversesAction) : null;
            if ($action === ModerationAction::ACCOUNT_BLOCKED && $before === UserStatus::Suspended) {
                $reversed = $this->activeAction($target, ModerationAction::ACCOUNT_SUSPENDED);
            }
            if ($reversesAction && $reversed === null) {
                throw ValidationException::withMessages(['status' => 'Enforcement akun aktif tidak ditemukan.']);
            }

            $target->status = $to;
            $target->save();
            if ($to !== UserStatus::Active) {
                DB::table('sessions')->where('user_id', $target->getKey())->delete();
            }
            $this->record($target, $actor, $action, $reason, $message, $note, $before, $to, $reversed);

            return $target->refresh();
        });
    }

    private function authorizeTarget(User $target, User $actor, UserStatus $to): void
    {
        if ($target->trashed() || $target->is($actor)) {
            throw ValidationException::withMessages(['status' => 'Tindakan terhadap akun ini tidak diizinkan.']);
        }
        if ($target->role === UserRole::Admin && ! $actor->isSuperAdmin()) {
            throw ValidationException::withMessages(['status' => 'Hanya super admin dapat menindak akun admin.']);
        }
        if ($target->role === UserRole::Admin && $target->admin_level === AdminLevel::SuperAdmin && $to !== UserStatus::Active) {
            $other = User::query()->whereKeyNot($target->getKey())->where('role', UserRole::Admin)
                ->where('admin_level', AdminLevel::SuperAdmin)->where('status', UserStatus::Active)->exists();
            if (! $other) {
                throw ValidationException::withMessages(['status' => 'Super admin aktif terakhir tidak dapat dinonaktifkan.']);
            }
        }
    }

    private function activeAction(User $target, string $action): ?ModerationAction
    {
        return ModerationAction::query()->where('user_id', $target->getKey())->where('action', $action)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('moderation_actions as reversals')
                ->whereColumn('reversals.reverses_moderation_action_id', 'moderation_actions.id'))
            ->latest('id')->first();
    }

    private function record(User $target, User $actor, string $action, ModerationReasonCode $reason, string $message, ?string $note, UserStatus $before, UserStatus $after, ?ModerationAction $reversed): void
    {
        $record = new ModerationAction;
        $record->forceFill(['action' => $action, 'reason_code' => $reason, 'subject_message' => trim($message),
            'note' => filled($note) ? trim((string) $note) : 'Tindakan moderasi akun dicatat.',
            'metadata' => ['status' => ['from' => $before->value, 'to' => $after->value]], 'created_at' => now()]);
        $record->admin()->associate($actor);
        $record->user()->associate($target);
        if ($reversed) {
            $record->reversedAction()->associate($reversed);
        }
        $record->save();
    }
}
