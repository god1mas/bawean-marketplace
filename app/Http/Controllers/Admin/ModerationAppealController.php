<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationAppealStatus;
use App\Http\Controllers\Controller;
use App\Models\ModerationAction;
use App\Models\ModerationAppeal;
use App\Services\TrustSafety\ModerationAppealService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerationAppealController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::enum(ModerationAppealStatus::class)]]);
        $appeals = ModerationAppeal::query()->with(['appellant:id,name', 'moderationAction:id,action,product_id,seller_profile_id,user_id'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByRaw("FIELD(status, 'pending', 'reviewing', 'upheld', 'overturned')")->latest()->paginate(20)->withQueryString();

        return view('admin.appeals.index', compact('appeals', 'filters'));
    }

    public function show(ModerationAppeal $appeal): View
    {
        $appeal->load(['appellant:id,name', 'assignedAdmin:id,name', 'moderationAction.admin:id,name', 'moderationAction.product:id,title', 'moderationAction.sellerProfile:id,display_name', 'moderationAction.user:id,name']);

        return view('admin.appeals.show', compact('appeal'));
    }

    public function storeAccount(Request $request, ModerationAction $action, ModerationAppealService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:20', 'max:2000'], 'appellant_user_id' => ['prohibited']]);
        $appeal = $service->submitForAccount($action, $request->user(), $data['reason']);

        return to_route('admin.appeals.show', $appeal)->with('status', 'Banding akun dicatat tanpa mengubah enforcement.');
    }

    public function claim(Request $request, ModerationAppeal $appeal, ModerationAppealService $service): RedirectResponse
    {
        $service->claim($appeal, $request->user());

        return back()->with('status', 'Banding mulai ditinjau.');
    }

    public function uphold(Request $request, ModerationAppeal $appeal, ModerationAppealService $service): RedirectResponse
    {
        $data = $request->validate(['decision_note' => ['required', 'string', 'min:10', 'max:2000']]);
        $service->uphold($appeal, $request->user(), $data['decision_note']);

        return back()->with('status', 'Enforcement dipertahankan.');
    }

    public function overturn(Request $request, ModerationAppeal $appeal, ModerationAppealService $service): RedirectResponse
    {
        $data = $request->validate(['decision_note' => ['required', 'string', 'min:10', 'max:2000']]);
        $service->overturn($appeal, $request->user(), $data['decision_note']);

        return back()->with('status', 'Enforcement dibatalkan dengan pemeriksaan state terkini.');
    }
}
