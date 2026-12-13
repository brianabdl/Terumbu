<?php

namespace App\Enums;

/**
 * How much of the cost estimate the client sees (CST-004, D-014).
 */
enum CostVisibility: string
{
    case Hidden = 'hidden';
    case Estimate = 'estimate';
    case EstimateAndActual = 'estimate_and_actual';

    public function label(): string
    {
        return match ($this) {
            self::Hidden => 'Tidak ditampilkan',
            self::Estimate => 'Estimasi saja',
            self::EstimateAndActual => 'Estimasi dan realisasi',
        };
    }
}
