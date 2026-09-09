<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationReasonCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\EnforcementRequest;
use App\Models\SellerProfile;
use App\Services\Merchant\RevokeMerchantVerification;
use Illuminate\Http\RedirectResponse;

class MerchantRevocationController extends Controller
{
    public function __invoke(EnforcementRequest $request, SellerProfile $seller, RevokeMerchantVerification $service): RedirectResponse
    {
        $data = $request->validated();
        $service->execute($seller, $request->user(), ModerationReasonCode::from($data['reason_code']), $data['subject_message'], $data['note'] ?? null);

        return back()->with('status', 'Verifikasi merchant dicabut.');
    }
}
