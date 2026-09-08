<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Pending = 'pending';
    case Reviewing = 'reviewing';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu peninjauan',
            self::Reviewing => 'Sedang ditinjau',
            self::Resolved => 'Selesai ditinjau',
            self::Rejected => 'Laporan ditutup',
        };
    }
}
