<?php

namespace App\Http\Controllers;

use App\Enums\SellerOperationalStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\VerificationEvidenceType;
use App\Http\Requests\ResubmitMerchantVerificationRequest;
use App\Http\Requests\ReviseMerchantVerificationRequest;
use App\Http\Requests\StoreMerchantVerificationRequest;
use App\Models\ModerationAction;
use App\Models\SellerProfile;
use App\Models\VerificationEvidence;
use App\Services\Merchant\DownloadMerchantEvidence;
use App\Services\Merchant\ReviseMerchantVerification;
use App\Services\Merchant\SubmitMerchantVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchantVerificationController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $seller = SellerProfile::query()
            ->where('user_id', $request->user()->getKey())
            ->first();

        if ($seller === null) {
            return redirect()->route('seller.profile.create')
                ->with('status', 'Aktifkan profil penjual sebelum mengajukan verifikasi merchant.');
        }

        $verificationRequest = $seller->verificationRequests()
            ->with('evidences')
            ->latest('submitted_at')
            ->first();

        $hasActiveRequest = $seller->verificationRequests()
            ->whereNotNull('active_seller_profile_id')
            ->exists();
        $isRevokedMerchant = $seller->seller_type === SellerType::Merchant
            && $seller->moderationActions()
                ->where('action', ModerationAction::MERCHANT_VERIFICATION_REVOKED)
                ->exists();

        return view('seller.merchant-verification', [
            'seller' => $seller,
            'verificationRequest' => $verificationRequest,
            'evidenceTypes' => VerificationEvidenceType::cases(),
            'maySubmit' => $seller->operational_status === SellerOperationalStatus::Active
                && ! $hasActiveRequest
                && ! ($seller->seller_type === SellerType::Merchant
                && $seller->verification_status === SellerVerificationStatus::Verified)
                && $seller->verification_status === SellerVerificationStatus::Unverified
                && ($seller->seller_type === SellerType::Personal || $isRevokedMerchant),
        ]);
    }

    public function store(
        StoreMerchantVerificationRequest $request,
        SubmitMerchantVerification $verification,
    ): RedirectResponse {
        $data = $request->safe()->only([
            'business_name',
            'owner_name',
            'business_category',
            'business_description',
            'business_number',
            'district',
            'village',
            'address',
            'whatsapp_number',
            'evidence_category',
        ]);

        try {
            $verification->submit(
                $request->user(),
                $data,
                $request->file('evidence_files', []),
            );
        } catch (RuntimeException) {
            return back()->withInput($request->safe()->except('evidence_files'))
                ->withErrors(['evidence_files' => 'Bukti usaha belum dapat disimpan. Silakan coba lagi.']);
        }

        return redirect()->route('seller.merchant-verification.create')
            ->with('status', 'Pengajuan merchant berhasil dikirim untuk pemeriksaan manual.');
    }

    public function evidence(
        VerificationEvidence $evidence,
        DownloadMerchantEvidence $download,
    ): StreamedResponse {
        Gate::authorize('view', $evidence);

        return $download->response($evidence);
    }

    public function update(
        ReviseMerchantVerificationRequest $request,
        ReviseMerchantVerification $revision,
    ): RedirectResponse {
        $data = $request->safe()->only([
            'business_name',
            'owner_name',
            'business_category',
            'business_description',
            'business_number',
            'district',
            'village',
            'address',
            'whatsapp_number',
            'evidence_category',
        ]);

        try {
            $revision->update($request->user(), $data, $request->file('evidence_files', []));
        } catch (RuntimeException) {
            return back()->withInput($request->safe()->except('evidence_files'))
                ->withErrors(['evidence_files' => 'Bukti usaha belum dapat disimpan. Silakan coba lagi.']);
        }

        return redirect()->route('seller.merchant-verification.create')
            ->with('status', 'Perbaikan data pengajuan berhasil disimpan.');
    }

    public function destroyEvidence(
        VerificationEvidence $evidence,
        Request $request,
        ReviseMerchantVerification $revision,
    ): RedirectResponse {
        Gate::authorize('view', $evidence);
        $revision->removeEvidence($request->user(), $evidence);

        return redirect()->route('seller.merchant-verification.create')
            ->with('status', 'Bukti usaha dihapus dari pengajuan.');
    }

    public function resubmit(
        ResubmitMerchantVerificationRequest $request,
        ReviseMerchantVerification $revision,
    ): RedirectResponse {
        $revision->resubmit($request->user());

        return redirect()->route('seller.merchant-verification.create')
            ->with('status', 'Pengajuan yang sama telah dikirim ulang untuk diperiksa.');
    }
}
