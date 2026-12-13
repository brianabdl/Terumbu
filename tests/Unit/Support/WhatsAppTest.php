<?php

use App\Support\WhatsApp;

test('normalises the forms people type to E.164', function (string $typed) {
    expect(WhatsApp::normalize($typed))->toBe('+6281234567890');
})->with([
    'local' => '081234567890',
    'local with dashes' => '0812-3456-7890',
    'local with spaces' => '0812 3456 7890',
    'country code' => '6281234567890',
    'plus country code' => '+6281234567890',
    'plus with spaces and dashes' => '+62 812-3456-7890',
    'brackets and dots' => '(0812) 3456.7890',
]);

test('rejects numbers that are not Indonesian mobile numbers', function (?string $typed) {
    expect(WhatsApp::normalize($typed))->toBeNull();
})->with([
    'empty' => '',
    'null' => null,
    'landline' => '0341123456',
    'too short' => '08123456',
    'too long' => '0812345678901234',
    'foreign' => '+6591234567',
    'letters' => '0812abc67890',
    'zero after country code' => '+62081234567890',
]);

test('groups a stored number for reading', function () {
    expect(WhatsApp::display('+6281234567890'))->toBe('+62 812-3456-7890');
});

test('masks the middle digits for client-facing screens', function () {
    expect(WhatsApp::mask('+6281234567890'))->toBe('+62 812-••••-7890')
        ->and(WhatsApp::mask('+62812345678'))->not->toContain('345');
});
