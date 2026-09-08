<?php

namespace App\Enums;

enum VerificationEvidenceType: string
{
    case BusinessNumber = 'business_number';
    case BusinessPermit = 'business_permit';
    case BusinessActivity = 'business_activity';
    case OtherBusinessDocument = 'other_business_document';

    public function label(): string
    {
        return match ($this) {
            self::BusinessNumber => 'NIB',
            self::BusinessPermit => 'Surat Keterangan Usaha / izin usaha',
            self::BusinessActivity => 'Bukti aktivitas / tempat usaha',
            self::OtherBusinessDocument => 'Dokumen usaha lainnya',
        };
    }
}
