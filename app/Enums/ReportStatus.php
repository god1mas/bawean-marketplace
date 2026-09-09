<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Pending = 'pending';
    case Reviewing = 'reviewing';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Reviewing],
            self::Reviewing => [self::Resolved, self::Rejected],
            self::Resolved, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Resolved, self::Rejected], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu ditinjau',
            self::Reviewing => 'Sedang ditinjau',
            self::Resolved => 'Selesai ditinjau',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'danger',
            self::Reviewing => 'warning',
            self::Resolved => 'success',
            self::Rejected => 'neutral',
        };
    }
}
