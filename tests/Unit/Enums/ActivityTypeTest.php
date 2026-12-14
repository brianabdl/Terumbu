<?php

use App\Enums\ActivityType;

test('reads date and value changes with their reason in Indonesian', function () {
    expect(ActivityType::ProjectTargetDateChanged->sentence('Sri (Pemilik)', [
        'old' => '2027-03-01',
        'new' => '2027-04-15',
        'reason' => 'Hujan deras dua minggu',
    ]))->toBe('Sri (Pemilik) mengubah target selesai dari 1 Mar 2027 ke 15 Apr 2027: Hujan deras dua minggu')
        ->and(ActivityType::ProjectValueChanged->sentence('Sri (Pemilik)', [
            'old' => 500_000_000,
            'new' => 525_000_000,
            'reason' => 'Tambah kanopi',
        ]))->toBe('Sri (Pemilik) mengubah nilai proyek dari Rp500.000.000 ke Rp525.000.000: Tambah kanopi');
});

test('leaves the reason out when none was given', function () {
    expect(ActivityType::ProjectPutOnHold->sentence('Sri (Pemilik)', []))
        ->toBe('Sri (Pemilik) menunda proyek');
});

test('hides only internal events from the client', function () {
    $internal = array_values(array_filter(
        ActivityType::cases(),
        fn (ActivityType $type) => ! $type->isClientVisible(),
    ));

    expect($internal)->toBe([ActivityType::ProjectCodeRotated, ActivityType::TrackerOpened, ActivityType::VersionDraftUploaded, ActivityType::WhatsappShareOpened, ActivityType::PinMessagePosted, ActivityType::SiteUpdateHidden, ActivityType::CostVisibilityChanged]);
});
