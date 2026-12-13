<?php

use App\Enums\ProjectStatus;
use App\Models\Project;
use Carbon\CarbonImmutable;

test('gets a readable TRB code from the safe alphabet (PRJ-003, D-002)', function () {
    $codes = Project::factory()->count(20)->create()->pluck('code');

    expect($codes->unique())->toHaveCount(20);
    $codes->each(fn (string $code) => expect($code)->toMatch('/^TRB-[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{4}$/'));
});

test('is late from the day after its target date in WIB (PRJ-008)', function (string $nowUtc, bool $late) {
    $this->travelTo(CarbonImmutable::parse($nowUtc, 'UTC'));

    $project = Project::factory()->make(['target_date' => '2027-01-10', 'status' => ProjectStatus::Active]);

    expect($project->isLate())->toBe($late);
})->with([
    'last minute of the target day in WIB' => ['2027-01-10 16:59:00', false],
    'first minute of the next day in WIB' => ['2027-01-10 17:00:00', true],
]);

test('stays late while on hold (D-026)', function () {
    $this->travelTo(CarbonImmutable::parse('2027-02-01'));

    $project = Project::factory()->make(['target_date' => '2027-01-10', 'status' => ProjectStatus::OnHold]);

    expect($project->isLate())->toBeTrue();
});

test('is never late once completed or cancelled', function (ProjectStatus $status) {
    $this->travelTo(CarbonImmutable::parse('2027-02-01'));

    $project = Project::factory()->make(['target_date' => '2027-01-10', 'status' => $status]);

    expect($project->isLate())->toBeFalse();
})->with([ProjectStatus::Completed, ProjectStatus::Cancelled]);
