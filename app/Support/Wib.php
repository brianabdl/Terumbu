<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Western Indonesia Time. Timestamps are stored in UTC; dates people see and
 * "today" checks (late, overdue, due) use the WIB calendar (NFR-L10N-003).
 */
final class Wib
{
    public const string TIMEZONE = 'Asia/Jakarta';

    private const array MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /**
     * Today's WIB calendar date at midnight in the app timezone, so it
     * compares directly with `date` columns and casts.
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(self::TIMEZONE)->toDateString());
    }

    /**
     * `13 Des 2026`.
     */
    public static function date(CarbonInterface $moment): string
    {
        $local = $moment->copy()->setTimezone(self::TIMEZONE);

        return $local->day.' '.self::MONTHS[$local->month - 1].' '.$local->year;
    }

    /**
     * `14.05 WIB`.
     */
    public static function time(CarbonInterface $moment): string
    {
        return $moment->copy()->setTimezone(self::TIMEZONE)->format('H.i').' WIB';
    }

    /**
     * `12 Jan 2027, 14.05 WIB`.
     */
    public static function dateTime(CarbonInterface $moment): string
    {
        return self::date($moment).', '.self::time($moment);
    }
}
