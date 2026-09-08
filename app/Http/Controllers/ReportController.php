<?php

namespace App\Http\Controllers;

use App\Enums\ReportReason;
use App\Enums\UserStatus;
use App\Http\Requests\StoreReportRequest;
use App\Models\Product;
use App\Models\Report;
use App\Services\Catalog\PublicCatalogQuery;
use App\Services\TrustSafety\CreateReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function create(Request $request, Product $product, PublicCatalogQuery $catalog): View
    {
        $this->ensureActiveActor($request);
        $product = $catalog->findProductBySlug($product->slug);

        $challenge = null;
        if ($request->user() === null) {
            $left = random_int(1, 9);
            $right = random_int(1, 9);
            $request->session()->put('guest_report_challenge', hash('sha256', (string) ($left + $right)));
            $challenge = "$left + $right";
        }

        return view('reports.create', [
            'product' => $product,
            'reasons' => $request->user() ? ReportReason::cases() : [ReportReason::IllegalItem],
            'challenge' => $challenge,
        ]);
    }

    public function store(
        StoreReportRequest $request,
        Product $product,
        PublicCatalogQuery $catalog,
        CreateReportService $reports,
    ): RedirectResponse {
        $product = $catalog->findProductBySlug($product->slug);
        $report = $reports->create(
            $product,
            $request->user(),
            ReportReason::from((string) $request->input('reason')),
            trim((string) $request->input('description')),
            $request->filled('reporter_contact') ? trim((string) $request->input('reporter_contact')) : null,
        );

        return redirect()->route('marketplace.product', $product->slug)
            ->with('status', 'Laporan '.$report->report_number.' berhasil dikirim untuk ditinjau.');
    }

    public function index(Request $request): View
    {
        return view('reports.index', [
            'reports' => Report::query()
                ->where('reporter_user_id', $request->user()->getKey())
                ->with('product:id,title,slug')
                ->latest()
                ->paginate(15),
        ]);
    }

    private function ensureActiveActor(Request $request): void
    {
        $user = $request->user();
        abort_if($user !== null && ($user->status !== UserStatus::Active || $user->trashed()), 403);
    }
}
