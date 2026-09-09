<?php

namespace App\Enums;

enum ModerationAppealStatus: string
{
    case Pending = 'pending';
    case Reviewing = 'reviewing';
    case Upheld = 'upheld';
    case Overturned = 'overturned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu ditinjau',
            self::Reviewing => 'Sedang ditinjau',
            self::Upheld => 'Keputusan dipertahankan',
            self::Overturned => 'Keputusan dibatalkan',
        };
    }
}
