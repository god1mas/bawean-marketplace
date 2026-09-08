<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportPriority;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectReportRequest;
use App\Http\Requests\ResolveReportRequest;
use App\Http\Requests\StartReportReviewRequest;
use App\Models\Report;
use App\Models\ReportEvidence;
use App\Services\TrustSafety\DownloadReportEvidence;
use App\Services\TrustSafety\ReportWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'priority' => ['nullable', Rule::enum(ReportPriority::class)],
            'reason' => ['nullable', Rule::enum(ReportReason::class)],
        ]);

        $reports = Report::query()
            ->with(['product:id,title,slug', 'sellerProfile:id,display_name,slug', 'assignedAdmin:id,name'])
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['priority'] ?? null, fn ($query, $value) => $query->where('priority', $value))
            ->when($filters['reason'] ?? null, fn ($query, $value) => $query->where('reason', $value))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END")
            ->oldest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.index', compact('reports', 'filters'));
    }

    public function show(Report $report): View
    {
        $report->load([
            'product:id,title,slug,seller_profile_id',
            'sellerProfile:id,display_name,slug,user_id',
            'reporter:id,name',
            'assignedAdmin:id,name',
            'evidences',
            'histories.actor:id,name',
            'moderationActions.admin:id,name',
        ]);

        return view('admin.reports.show', compact('report'));
    }

    public function evidence(ReportEvidence $evidence, DownloadReportEvidence $download): StreamedResponse
    {
        Gate::authorize('view', $evidence);

        return $download->response($evidence);
    }

    public function claim(StartReportReviewRequest $request, Report $report, ReportWorkflowService $workflow): RedirectResponse
    {
        $workflow->claim($report, $request->user());

        return to_route('admin.reports.show', $report)->with('status', 'Pemeriksaan laporan dimulai.');
    }

    public function resolve(ResolveReportRequest $request, Report $report, ReportWorkflowService $workflow): RedirectResponse
    {
        $workflow->resolve($report, $request->user(), $request->validated('resolution'), $request->validated('admin_note'));

        return to_route('admin.reports.show', $report)->with('status', 'Laporan telah diselesaikan.');
    }

    public function reject(RejectReportRequest $request, Report $report, ReportWorkflowService $workflow): RedirectResponse
    {
        $workflow->reject($report, $request->user(), $request->validated('resolution'), $request->validated('admin_note'));

        return to_route('admin.reports.show', $report)->with('status', 'Laporan telah ditolak dan ditutup.');
    }
}
