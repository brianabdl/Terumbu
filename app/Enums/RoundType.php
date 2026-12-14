<?php

namespace App\Enums;

/**
 * What a published design version was for (D-007, RVA-003, RVA-005,
 * RVA-011).
 */
enum RoundType: string
{
    case Round = 'round';
    case Additional = 'additional';
    case Studio = 'studio';

    public function label(): string
    {
        return match ($this) {
            self::Round => 'Putaran revisi',
            self::Additional => 'Putaran tambahan',
            self::Studio => 'Perbaikan dari studio',
        };
    }
}
