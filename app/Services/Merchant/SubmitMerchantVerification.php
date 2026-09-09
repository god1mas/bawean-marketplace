<?php

namespace App\Services\Merchant;

use App\Enums\SellerOperationalStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationEvidenceType;
use App\Enums\VerificationRequestStatus;
use App\Models\ModerationAction;
use App\Models\User;
use App\Models\VerificationEvidence;
use App\Models\VerificationRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SubmitMerchantVerification
{
    public function __construct(private MerchantEvidenceStorage $storage) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function submit(User $user, array $data, array $files): VerificationRequest
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $data, $files, &$storedPaths): VerificationRequest {
                $account = User::query()->lockForUpdate()->findOrFail($user->getKey());

                if ($account->status !== UserStatus::Active) {
                    throw ValidationException::withMessages([
                        'business_name' => 'Verifikasi merchant tidak tersedia untuk akun ini.',
                    ]);
                }

                $seller = $account->sellerProfile()->lockForUpdate()->first();

                if ($seller === null || $seller->trashed()) {
                    throw ValidationException::withMessages([
                        'business_name' => 'Aktifkan profil penjual sebelum mengajukan verifikasi merchant.',
                    ]);
                }

                if ($seller->operational_status !== SellerOperationalStatus::Active) {
                    throw ValidationException::withMessages([
                        'business_name' => 'Verifikasi merchant tidak tersedia selama profil penjual ditangguhkan.',
                    ]);
                }

                if ($seller->seller_type === SellerType::Merchant
                    && $seller->verification_status === SellerVerificationStatus::Verified) {
                    throw ValidationException::withMessages([
                        'business_name' => 'Profil ini sudah menjadi merchant terverifikasi.',
                    ]);
                }

                $hasRejectedRequest = $seller->verificationRequests()
                    ->where('status', VerificationRequestStatus::Rejected)
                    ->lockForUpdate()
                    ->exists();

                if ($seller->verification_status === SellerVerificationStatus::Rejected || $hasRejectedRequest) {
                    throw ValidationException::withMessages([
                        'business_name' => 'Pengajuan merchant sebelumnya telah ditutup dan tidak dapat diajukan ulang.',
                    ]);
                }

                $isInitialApplication = $seller->seller_type === SellerType::Personal
                    && $seller->verified_by === null
                    && $seller->verified_at === null;
                $isRevokedMerchant = $seller->seller_type === SellerType::Merchant
                    && $seller->moderationActions()
                        ->where('action', ModerationAction::MERCHANT_VERIFICATION_REVOKED)
                        ->exists();

                if ($seller->verification_status !== SellerVerificationStatus::Unverified
                    || (! $isInitialApplication && ! $isRevokedMerchant)) {
                    throw ValidationException::withMessages([
                        'business_name' => 'Status profil penjual tidak memenuhi syarat untuk pengajuan merchant baru.',
                    ]);
                }

                $hasActiveRequest = $seller->verificationRequests()
                    ->whereIn('status', array_map(
                        fn (VerificationRequestStatus $status) => $status->value,
                        [
                            VerificationRequestStatus::Pending,
                            VerificationRequestStatus::Reviewing,
                            VerificationRequestStatus::RevisionRequired,
                        ],
                    ))
                    ->lockForUpdate()
                    ->exists();

                if ($hasActiveRequest) {
                    throw ValidationException::withMessages([
                        'business_name' => 'Pengajuan merchant aktif sudah tersedia. Tunggu atau ikuti arahan perbaikan pada pengajuan tersebut.',
                    ]);
                }

                $request = $seller->verificationRequests()->make($data);
                $request->forceFill([
                    'request_number' => $this->uniqueNumber(),
                    'active_seller_profile_id' => $seller->getKey(),
                    'status' => VerificationRequestStatus::Pending,
                    'submitted_at' => now(),
                    'reviewing_at' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'admin_note' => null,
                ]);
                $request->save();

                $category = VerificationEvidenceType::from((string) $data['evidence_category']);

                foreach ($files as $file) {
                    $metadata = $this->storage->store($file, $seller, $request);
                    $storedPaths[] = $metadata['path'];

                    $evidence = new VerificationEvidence;
                    $evidence->forceFill($metadata + ['category' => $category]);
                    $evidence->verificationRequest()->associate($request);
                    $evidence->save();
                }

                $seller->verification_status = SellerVerificationStatus::Pending;
                $seller->save();

                return $request->load('evidences');
            });
        } catch (UniqueConstraintViolationException) {
            $this->storage->delete($storedPaths);

            throw ValidationException::withMessages([
                'business_name' => 'Pengajuan merchant aktif sudah tersedia.',
            ]);
        } catch (Throwable $exception) {
            $this->storage->delete($storedPaths);

            throw $exception;
        }
    }

    private function uniqueNumber(): string
    {
        do {
            $number = 'VM-'.now()->format('Y').'-'.Str::upper(Str::random(12));
        } while (VerificationRequest::query()->where('request_number', $number)->exists());

        return $number;
    }
}
