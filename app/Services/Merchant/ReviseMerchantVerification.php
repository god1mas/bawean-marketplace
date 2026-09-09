<?php

namespace App\Services\Merchant;

use App\Enums\SellerOperationalStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\VerificationEvidenceType;
use App\Enums\VerificationRequestStatus;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\VerificationEvidence;
use App\Models\VerificationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReviseMerchantVerification
{
    public function __construct(private MerchantEvidenceStorage $storage) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function update(User $user, array $data, array $files): VerificationRequest
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $data, $files, &$storedPaths): VerificationRequest {
                [$seller, $request] = $this->lockRevision($user);

                $existingCount = $request->evidences()->lockForUpdate()->count();
                if ($existingCount + count($files) > 6) {
                    throw ValidationException::withMessages([
                        'evidence_files' => 'Maksimal enam file bukti untuk satu pengajuan.',
                    ]);
                }

                $request->fill($data)->save();

                if ($files !== []) {
                    $category = VerificationEvidenceType::from((string) $data['evidence_category']);

                    foreach ($files as $file) {
                        $metadata = $this->storage->store($file, $seller, $request);
                        $storedPaths[] = $metadata['path'];

                        $evidence = new VerificationEvidence;
                        $evidence->forceFill($metadata + ['category' => $category]);
                        $evidence->verificationRequest()->associate($request);
                        $evidence->save();
                    }
                }

                return $request->load('evidences');
            });
        } catch (Throwable $exception) {
            $this->storage->delete($storedPaths);

            throw $exception;
        }
    }

    public function removeEvidence(User $user, VerificationEvidence $evidence): void
    {
        DB::transaction(function () use ($user, $evidence): void {
            [$seller, $request] = $this->lockRevision($user, $evidence->verification_request_id);
            $lockedEvidence = VerificationEvidence::query()->lockForUpdate()->findOrFail($evidence->getKey());

            if ($lockedEvidence->verification_request_id !== $request->getKey()
                || $lockedEvidence->disk !== MerchantEvidenceStorage::DISK
                || ! str_starts_with($lockedEvidence->path, "merchant-evidence/{$seller->getKey()}/{$request->getKey()}/")) {
                abort(404);
            }

            $path = $lockedEvidence->path;
            $lockedEvidence->delete();

            DB::afterCommit(fn () => $this->storage->delete([$path]));
        });
    }

    public function resubmit(User $user): VerificationRequest
    {
        return DB::transaction(function () use ($user): VerificationRequest {
            [$seller, $request] = $this->lockRevision($user);

            if (! $request->evidences()->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'evidence_files' => 'Minimal satu bukti usaha diperlukan sebelum pengajuan dikirim ulang.',
                ]);
            }

            foreach (['business_name', 'owner_name', 'business_category', 'business_description', 'district', 'village', 'address', 'whatsapp_number'] as $field) {
                if (! is_string($request->{$field}) || trim($request->{$field}) === '') {
                    throw ValidationException::withMessages([
                        $field => 'Lengkapi kembali data pengajuan sebelum dikirim ulang.',
                    ]);
                }
            }

            $request->forceFill([
                'status' => VerificationRequestStatus::Pending,
                'submitted_at' => now(),
                'reviewing_at' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();

            $seller->forceFill([
                'seller_type' => SellerType::Personal,
                'verification_status' => SellerVerificationStatus::Pending,
                'verified_by' => null,
                'verified_at' => null,
            ])->save();

            return $request->refresh();
        });
    }

    /** @return array{SellerProfile, VerificationRequest} */
    private function lockRevision(User $user, ?int $requestId = null): array
    {
        $seller = $user->sellerProfile()->lockForUpdate()->first();

        if ($seller === null || $seller->trashed()
            || $seller->operational_status !== SellerOperationalStatus::Active
            || $seller->seller_type !== SellerType::Personal
            || $seller->verification_status !== SellerVerificationStatus::Pending) {
            throw ValidationException::withMessages([
                'revision' => 'Profil penjual tidak memenuhi syarat untuk memperbaiki pengajuan ini.',
            ]);
        }

        $requestQuery = $seller->verificationRequests()
            ->where('status', VerificationRequestStatus::RevisionRequired)
            ->lockForUpdate();

        if ($requestId !== null) {
            $requestQuery->whereKey($requestId);
        }

        $request = $requestQuery->first();
        if ($request === null || $request->active_seller_profile_id !== $seller->getKey()) {
            throw ValidationException::withMessages([
                'revision' => 'Pengajuan ini tidak tersedia untuk diperbaiki.',
            ]);
        }

        return [$seller, $request];
    }
}
