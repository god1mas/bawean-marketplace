<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveMerchantVerificationRequest;
use App\Http\Requests\RejectMerchantVerificationRequest;
use App\Http\Requests\RequestMerchantVerificationRevisionRequest;
use App\Http\Requests\StartMerchantVerificationReviewRequest;
use App\Models\VerificationEvidence;
use App\Models\VerificationRequest;
use App\Services\Merchant\DownloadMerchantEvidence;
use App\Services\Merchant\ReviewMerchantVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchantVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(VerificationRequestStatus::class)],
        ]);

        $requests = VerificationRequest::query()
            ->with([
                'sellerProfile:id,user_id,display_name',
                'sellerProfile.user:id,name',
                'reviewer:id,name',
            ])
            ->when(
                $validated['status'] ?? null,
                fn ($query, string $status) => $query->where('status', $status),
            )
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.verifications.index', [
            'requests' => $requests,
            'statuses' => VerificationRequestStatus::cases(),
            'selectedStatus' => $validated['status'] ?? null,
        ]);
    }

    public function show(VerificationRequest $verificationRequest): View
    {
        $verificationRequest->load([
            'sellerProfile.user:id,name',
            'reviewer:id,name',
            'evidences',
            'moderationActions.admin:id,name',
        ]);

        return view('admin.verifications.show', compact('verificationRequest'));
    }

    public function evidence(
        VerificationEvidence $evidence,
        DownloadMerchantEvidence $download,
    ): StreamedResponse {
        Gate::authorize('view', $evidence);

        return $download->response($evidence);
    }

    public function start(
        StartMerchantVerificationReviewRequest $request,
        VerificationRequest $verificationRequest,
        ReviewMerchantVerification $review,
    ): RedirectResponse {
        $review->start($verificationRequest, $request->user());

        return redirect()->route('admin.verifications.show', $verificationRequest)
            ->with('status', 'Pemeriksaan pengajuan merchant dimulai.');
    }

    public function approve(
        ApproveMerchantVerificationRequest $request,
        VerificationRequest $verificationRequest,
        ReviewMerchantVerification $review,
    ): RedirectResponse {
        $approved = $review->approve(
            $verificationRequest,
            $request->user(),
            $request->validated('note'),
        );

        return redirect()->route('admin.verifications.show', $approved)
            ->with('status', 'Pengajuan disetujui. Penjual kini menjadi merchant terverifikasi.');
    }

    public function requestRevision(
        RequestMerchantVerificationRevisionRequest $request,
        VerificationRequest $verificationRequest,
        ReviewMerchantVerification $review,
    ): RedirectResponse {
        $revised = $review->requestRevision(
            $verificationRequest,
            $request->user(),
            $request->validated('revision_reason'),
        );

        return redirect()->route('admin.verifications.show', $revised)
            ->with('status', 'Perbaikan pengajuan telah diminta kepada penjual.');
    }

    public function reject(
        RejectMerchantVerificationRequest $request,
        VerificationRequest $verificationRequest,
        ReviewMerchantVerification $review,
    ): RedirectResponse {
        $rejected = $review->reject(
            $verificationRequest,
            $request->user(),
            $request->validated('rejection_reason'),
        );

        return redirect()->route('admin.verifications.show', $rejected)
            ->with('status', 'Pengajuan merchant telah ditolak.');
    }
}
