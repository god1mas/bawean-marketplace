<?php

namespace App\Enums;

enum ModerationReasonCode: string
{
    case IllegalOrDangerous = 'illegal_or_dangerous';
    case FraudOrScam = 'fraud_or_scam';
    case Counterfeit = 'counterfeit';
    case RegulatedOrRestricted = 'regulated_or_restricted';
    case ProhibitedService = 'prohibited_service';
    case OtherPolicy = 'other_policy';

    public function label(): string
    {
        return match ($this) {
            self::IllegalOrDangerous => 'Barang ilegal atau berbahaya',
            self::FraudOrScam => 'Penipuan atau scam',
            self::Counterfeit => 'Barang diduga palsu',
            self::RegulatedOrRestricted => 'Barang diatur atau dibatasi',
            self::ProhibitedService => 'Layanan yang dilarang',
            self::OtherPolicy => 'Kebijakan lainnya',
        };
    }
}
