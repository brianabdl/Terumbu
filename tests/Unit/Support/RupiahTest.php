<?php

use App\Support\Rupiah;

test('writes whole rupiah with dot thousands separators and no space', function (int $amount, string $expected) {
    expect(Rupiah::format($amount))->toBe($expected);
})->with([
    [0, 'Rp0'],
    [10_000, 'Rp10.000'],
    [125_000_000, 'Rp125.000.000'],
    [100_000_000_000, 'Rp100.000.000.000'],
    [-5_000_000, '-Rp5.000.000'],
]);
