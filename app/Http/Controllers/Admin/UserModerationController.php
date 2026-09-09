<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationReasonCode;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnforcementRequest;
use App\Models\User;
use App\Services\TrustSafety\AccountModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserModerationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::enum(UserStatus::class)], 'role' => ['nullable', Rule::enum(UserRole::class)]]);
        $search = trim((string) ($filters['q'] ?? ''));
        $users = User::query()->with('sellerProfile:id,user_id,display_name,seller_type,verification_status,operational_status')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['role'] ?? null, fn ($query, $value) => $query->where('role', $value))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'filters'));
    }

    public function show(User $user): View
    {
        $user->load(['sellerProfile', 'moderationAppeals'])->load(['receivedModerationActions' => fn ($query) => $query->with('appeal')->latest()->limit(20)]);

        return view('admin.users.show', ['managedUser' => $user, 'reasonCodes' => ModerationReasonCode::cases()]);
    }

    public function suspend(EnforcementRequest $request, User $user, AccountModerationService $service): RedirectResponse
    {
        return $this->apply($request, $user, fn (...$args) => $service->suspend(...$args), 'Akun ditangguhkan.');
    }

    public function restore(EnforcementRequest $request, User $user, AccountModerationService $service): RedirectResponse
    {
        return $this->apply($request, $user, fn (...$args) => $service->restore(...$args), 'Akun dipulihkan.');
    }

    public function block(EnforcementRequest $request, User $user, AccountModerationService $service): RedirectResponse
    {
        return $this->apply($request, $user, fn (...$args) => $service->block(...$args), 'Akun diblokir.');
    }

    public function unblock(EnforcementRequest $request, User $user, AccountModerationService $service): RedirectResponse
    {
        return $this->apply($request, $user, fn (...$args) => $service->unblock(...$args), 'Blokir akun dibatalkan.');
    }

    private function apply(EnforcementRequest $request, User $user, callable $action, string $message): RedirectResponse
    {
        $data = $request->validated();
        $action($user, $request->user(), ModerationReasonCode::from($data['reason_code']), $data['subject_message'], $data['note'] ?? null);

        return to_route('admin.users.show', $user)->with('status', $message);
    }
}
