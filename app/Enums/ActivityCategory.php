<?php

namespace App\Enums;

/**
 * The history filter groups (ACT-006).
 */
enum ActivityCategory: string
{
    case Stage = 'tahap';
    case Design = 'desain';
    case Payment = 'pembayaran';
    case Site = 'lapangan';
    case Project = 'proyek';

    public function label(): string
    {
        return match ($this) {
            self::Stage => 'Tahap',
            self::Design => 'Desain',
            self::Payment => 'Pembayaran',
            self::Site => 'Lapangan',
            self::Project => 'Proyek',
        };
    }
}
