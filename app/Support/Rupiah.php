<?php

namespace App\Support;

/**
 * Whole-rupiah amounts written the Indonesian way: `Rp125.000.000`
 * (NFR-L10N-002, D-025).
 */
final class Rupiah
{
    public static function format(int $amount): string
    {
        $digits = number_format(abs($amount), 0, ',', '.');

        return ($amount < 0 ? '-' : '').'Rp'.$digits;
    }
}
