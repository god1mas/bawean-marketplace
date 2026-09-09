<?php

namespace App\Services\Merchant;

use App\Enums\SellerOperationalStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Models\SellerProfile;
use Illuminate\Auth\Access\AuthorizationException;

class MerchantPublishingService
{
    public function ensureEligible(SellerProfile $seller): void
    {
        if ($seller->operational_status !== SellerOperationalStatus::Active
            || $seller->seller_type !== SellerType::Merchant
            || $seller->verification_status !== SellerVerificationStatus::Verified) {
            throw new AuthorizationException('Profil penjual belum memenuhi syarat untuk Katalog UMKM.');
        }
    }
}
