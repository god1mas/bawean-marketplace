<?php

namespace App\Http\Controllers;

use App\Models\ModerationAction;
use App\Services\TrustSafety\ModerationAppealService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModerationAppealController extends Controller
{
    public function index(Request $request): View
    {
        $appeals = $request->user()->moderationAppeals()->with('moderationAction')->latest()->paginate(15);

        return view('appeals.index', compact('appeals'));
    }

    public function store(Request $request, ModerationAction $action, ModerationAppealService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:20', 'max:2000']]);
        $service->submitSelf($action, $request->user(), $data['reason']);

        return to_route('appeals.index')->with('status', 'Banding berhasil dikirim.');
    }
}
