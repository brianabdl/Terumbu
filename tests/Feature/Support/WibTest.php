<?php

use App\Support\Wib;
use Carbon\CarbonImmutable;

test('today follows the WIB calendar when UTC is still on the previous day', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-13 17:30:00', 'UTC'));

    expect(Wib::today()->toDateString())->toBe('2026-12-14');
});

test('today stays on the same day before midnight WIB', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-13 16:59:59', 'UTC'));

    expect(Wib::today()->toDateString())->toBe('2026-12-13');
});

test('today compares directly with date values in the app timezone', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-13 17:30:00', 'UTC'));

    $targetDate = CarbonImmutable::parse('2026-12-13');

    expect($targetDate->lt(Wib::today()))->toBeTrue()
        ->and(Wib::today()->equalTo(CarbonImmutable::parse('2026-12-14')))->toBeTrue();
});

test('formats dates with Indonesian month abbreviations', function (string $utc, string $expected) {
    expect(Wib::date(CarbonImmutable::parse($utc, 'UTC')))->toBe($expected);
})->with([
    ['2026-12-13 03:00:00', '13 Des 2026'],
    ['2027-08-05 03:00:00', '5 Agu 2027'],
    ['2027-05-01 03:00:00', '1 Mei 2027'],
    ['2026-12-31 18:00:00', '1 Jan 2027'],
]);

test('formats times in WIB with a dot and the zone name', function () {
    $moment = CarbonImmutable::parse('2027-01-12 07:05:00', 'UTC');

    expect(Wib::time($moment))->toBe('14.05 WIB')
        ->and(Wib::dateTime($moment))->toBe('12 Jan 2027, 14.05 WIB');
});
