<?php

namespace App\Enums;

/**
 * Where a revision pin stands (02 §3.4).
 */
enum PinStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Baru',
            self::InProgress => 'Dikerjakan',
            self::Done => 'Selesai',
            self::Declined => 'Ditolak',
            self::Withdrawn => 'Ditarik',
        };
    }

    /**
     * Still waiting on the studio.
     */
    public function isOpen(): bool
    {
        return $this === self::Open || $this === self::InProgress;
    }
}
