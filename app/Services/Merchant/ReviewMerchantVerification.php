<?php

namespace App\Services\Merchant;

use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationRequestStatus;
use App\Models\ModerationAction;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewMerchantVerification
{
    public function __construct(private AppendMerchantModerationAction $audit) {}

    public function start(VerificationRequest $verificationRequest, User $admin): VerificationRequest
    {
        Gate::forUser($admin)->authorize('access-admin');

        return DB::transaction(function () use ($verificationRequest, $admin): VerificationRequest {
            $request = VerificationRequest::query()->lockForUpdate()->findOrFail($verificationRequest->getKey());
            $seller = SellerProfile::query()->with('user')->lockForUpdate()->find($request->seller_profile_id);

            if ($request->status !== VerificationRequestStatus::Pending) {
                throw ValidationException::withMessages([
                    'review' => 'Pengajuan ini sudah diambil atau tidak dapat mulai diperiksa.',
                ]);
            }

            if ($seller === null || $request->active_seller_profile_id !== $seller->getKey()
                || $seller->seller_type !== SellerType::Personal
                || $seller->verification_status !== SellerVerificationStatus::Pending
                || $seller->verified_by !== null || $seller->verified_at !== null
                || $seller->user === null || $seller->user->trashed()
                || $seller->user->status !== UserStatus::Active) {
                throw ValidationException::withMessages([
                    'review' => 'Pengajuan dan profil penjual tidak berada pada status yang konsisten.',
                ]);
            }

            $request->forceFill([
                'status' => VerificationRequestStatus::Reviewing,
                'reviewed_by' => $admin->getKey(),
                'reviewing_at' => now(),
            ])->save();

            $this->audit->record(
                $admin,
                $request,
                ModerationAction::MERCHANT_REVIEW_STARTED,
                'Pemeriksaan pengajuan merchant dimulai.',
                ['request_status' => ['from' => 'pending', 'to' => 'reviewing']],
            );

            return $request->refresh();
        });
    }

    public function approve(VerificationRequest $verificationRequest, User $admin, string $note): VerificationRequest
    {
        Gate::forUser($admin)->authorize('access-admin');

        return DB::transaction(function () use ($verificationRequest, $admin, $note): VerificationRequest {
            $request = VerificationRequest::query()->lockForUpdate()->findOrFail($verificationRequest->getKey());

            if (! in_array($request->status, [VerificationRequestStatus::Reviewing, VerificationRequestStatus::Approved], true)) {
                throw ValidationException::withMessages([
                    'approval' => 'Pengajuan harus sedang diperiksa sebelum dapat disetujui.',
                ]);
            }

            if ($request->reviewed_by !== $admin->getKey() && $request->status === VerificationRequestStatus::Reviewing) {
                throw ValidationException::withMessages([
                    'approval' => 'Pengajuan ini sedang diperiksa oleh admin lain.',
                ]);
            }

            $seller = SellerProfile::query()->with('user')->lockForUpdate()->find($request->seller_profile_id);

            if ($request->status === VerificationRequestStatus::Approved) {
                if ($request->reviewed_by === $admin->getKey()
                    && $seller !== null
                    && $seller->seller_type === SellerType::Merchant
                    && $seller->verification_status === SellerVerificationStatus::Verified
                    && $seller->verified_by !== null
                    && $seller->verified_at !== null
                    && $request->reviewed_by !== null
                    && $request->reviewed_at !== null) {
                    return $request;
                }

                throw ValidationException::withMessages([
                    'approval' => 'Status pengajuan dan profil merchant tidak konsisten.',
                ]);
            }

            $hasEvidence = $request->evidences()->lockForUpdate()->first() !== null;

            if ($seller === null || $seller->seller_type !== SellerType::Personal
                || $seller->verification_status !== SellerVerificationStatus::Pending
                || $seller->user === null || $seller->user->trashed()
                || $seller->user->status !== UserStatus::Active
                || ! $hasEvidence) {
                throw ValidationException::withMessages([
                    'approval' => 'Pengajuan tidak lagi memenuhi syarat untuk disetujui.',
                ]);
            }

            $approvedAt = now();

            $request->forceFill([
                'status' => VerificationRequestStatus::Approved,
                'active_seller_profile_id' => null,
                'reviewed_at' => $approvedAt,
            ])->save();

            $seller->forceFill([
                'seller_type' => SellerType::Merchant,
                'verification_status' => SellerVerificationStatus::Verified,
                'verified_by' => $admin->getKey(),
                'verified_at' => $approvedAt,
            ])->save();

            $this->audit->record(
                $admin,
                $request,
                ModerationAction::MERCHANT_APPROVED,
                $note,
                [
                    'request_status' => ['from' => 'reviewing', 'to' => 'approved'],
                    'seller_type' => ['from' => 'personal', 'to' => 'merchant'],
                    'verification_status' => ['from' => 'pending', 'to' => 'verified'],
                ],
            );

            return $request->refresh();
        });
    }

    public function requestRevision(VerificationRequest $verificationRequest, User $admin, string $reason): VerificationRequest
    {
        return $this->decide(
            $verificationRequest,
            $admin,
            VerificationRequestStatus::RevisionRequired,
            SellerVerificationStatus::Pending,
            ModerationAction::MERCHANT_REVISION_REQUESTED,
            $reason,
        );
    }

    public function reject(VerificationRequest $verificationRequest, User $admin, string $reason): VerificationRequest
    {
        return $this->decide(
            $verificationRequest,
            $admin,
            VerificationRequestStatus::Rejected,
            SellerVerificationStatus::Rejected,
            ModerationAction::MERCHANT_REJECTED,
            $reason,
        );
    }

    private function decide(
        VerificationRequest $verificationRequest,
        User $admin,
        VerificationRequestStatus $targetStatus,
        SellerVerificationStatus $sellerStatus,
        string $action,
        string $reason,
    ): VerificationRequest {
        Gate::forUser($admin)->authorize('access-admin');

        return DB::transaction(function () use ($verificationRequest, $admin, $targetStatus, $sellerStatus, $action, $reason): VerificationRequest {
            $request = VerificationRequest::query()->lockForUpdate()->findOrFail($verificationRequest->getKey());

            $seller = SellerProfile::query()->with('user')->lockForUpdate()->find($request->seller_profile_id);

            if ($request->status === $targetStatus) {
                $expectedActiveMarker = $targetStatus === VerificationRequestStatus::RevisionRequired
                    ? $request->seller_profile_id
                    : null;

                if ($request->reviewed_by === $admin->getKey()
                    && $request->active_seller_profile_id === $expectedActiveMarker
                    && $seller?->seller_type === SellerType::Personal
                    && $seller->verification_status === $sellerStatus
                    && $seller->verified_by === null
                    && $seller->verified_at === null) {
                    return $request;
                }

                throw ValidationException::withMessages([
                    'decision' => 'Status pengajuan dan profil penjual tidak konsisten.',
                ]);
            }

            if ($request->status !== VerificationRequestStatus::Reviewing) {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan harus sedang diperiksa sebelum keputusan ini dapat dibuat.',
                ]);
            }

            if ($request->reviewed_by !== $admin->getKey()) {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan ini sedang diperiksa oleh admin lain.',
                ]);
            }

            if ($seller === null || $seller->seller_type !== SellerType::Personal
                || $seller->verification_status !== SellerVerificationStatus::Pending
                || $seller->user === null || $seller->user->trashed()
                || $seller->user->status !== UserStatus::Active) {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan tidak lagi memenuhi syarat untuk diproses.',
                ]);
            }

            $decidedAt = now();
            $request->forceFill([
                'status' => $targetStatus,
                'active_seller_profile_id' => $targetStatus === VerificationRequestStatus::Rejected
                    ? null
                    : $seller->getKey(),
                'reviewed_at' => $decidedAt,
                'admin_note' => $reason,
            ])->save();

            $seller->forceFill([
                'seller_type' => SellerType::Personal,
                'verification_status' => $sellerStatus,
                'verified_by' => null,
                'verified_at' => null,
            ])->save();

            $this->audit->record(
                $admin,
                $request,
                $action,
                $reason,
                [
                    'request_status' => ['from' => 'reviewing', 'to' => $targetStatus->value],
                    'verification_status' => ['from' => 'pending', 'to' => $sellerStatus->value],
                ],
            );

            return $request->refresh();
        });
    }
}
