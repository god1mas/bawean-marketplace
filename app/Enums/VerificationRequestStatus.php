<?php

namespace App\Enums;

enum VerificationRequestStatus: string
{
    case Pending = 'pending';
    case Reviewing = 'reviewing';
    case RevisionRequired = 'revision_required';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pemeriksaan',
            self::Reviewing => 'Sedang diperiksa',
            self::RevisionRequired => 'Perlu diperbaiki',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Reviewing, self::RevisionRequired], true);
    }
}
