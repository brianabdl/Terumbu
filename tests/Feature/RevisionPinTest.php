<?php

use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\DesignVersionStatus;
use App\Enums\PinStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\DesignVersion;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\Stage;
use App\Models\TrackerSession;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('local'));

/**
 * A design stage awaiting approval on v1, with a client cookie and a member.
 *
 * @return array{0: Project, 1: Stage, 2: DesignVersion, 3: string, 4: User}
 */
function reviewedDesign(): array
{
    [$member, $project, $stage] = designStage(StageStatus::AwaitingApproval);
    $version = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    [, $token] = TrackerSession::start($project);

    return [$project, $stage, $version, json_encode([$token]), $member];
}

function pinInput(DesignVersion $version, array $overrides = []): array
{
    return [
        'design_version_id' => $version->id,
        'note' => 'Atap dibuat lebih landai',
        'point' => ['type' => 'model', 'position' => '1m 6m 2m', 'normal' => '0m 1m 0m'],
        'camera' => ['type' => 'model', 'orbit' => '10deg 75deg 12m', 'target' => '0m 2m 0m', 'fov' => '30deg'],
        ...$overrides,
    ];
}

function clientPinRoute(Project $project, Stage $stage): string
{
    return route('tracker.pins.store', ['code' => $project->code, 'stage' => $stage->id]);
}

test('a pin keeps the surface point and camera, and the first one sends the stage back (AC-F04-01, AC-F04-03)', function () {
    [$project, $stage, $version, $cookie] = reviewedDesign();

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(clientPinRoute($project, $stage), pinInput($version))
        ->assertSessionHasNoErrors();

    $pin = RevisionPin::query()->sole();

    expect($pin->point['position'])->toBe('1m 6m 2m')
        ->and($pin->camera['orbit'])->toBe('10deg 75deg 12m')
        ->and($pin->number)->toBe(1)
        ->and($pin->is_internal)->toBeFalse()
        ->and($stage->refresh()->status)->toBe(StageStatus::InProgress)
        ->and($project->activityEvents()->where('type', ActivityType::StageRevisionRequested)->count())->toBe(1)
        ->and($project->activityEvents()->where('type', ActivityType::PinCreated)->sole()->client_visible)->toBeTrue();

    $this->withCookie(TrackerSession::COOKIE, $cookie)->post(clientPinRoute($project, $stage), pinInput($version, ['point' => null, 'camera' => null, 'note' => 'Warna lebih hangat']));

    expect(RevisionPin::query()->pluck('number')->all())->toBe([1, 2])
        ->and($project->activityEvents()->where('type', ActivityType::StageRevisionRequested)->count())->toBe(1);
});

test('a pin needs a note and a version still in review (AC-F04-06)', function () {
    [$project, $stage, $version, $cookie] = reviewedDesign();

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(clientPinRoute($project, $stage), pinInput($version, ['note' => '']))
        ->assertSessionHasErrors(['note' => 'Tulis apa yang ingin diubah di bagian ini.']);

    $version->update(['status' => DesignVersionStatus::Superseded]);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(clientPinRoute($project, $stage), pinInput($version))
        ->assertSessionHasErrors(['note' => 'Versi ini sudah diganti. Beri revisi di versi terbaru.']);

    expect(RevisionPin::query()->count())->toBe(0);
});

test('a version takes at most 50 open client pins (DRV-027)', function () {
    [$project, $stage, $version, $cookie] = reviewedDesign();
    foreach (range(1, 50) as $number) {
        RevisionPin::factory()->create(['design_version_id' => $version->id, 'number' => $number]);
    }

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(clientPinRoute($project, $stage), pinInput($version))
        ->assertSessionHasErrors('note');

    expect(RevisionPin::query()->count())->toBe(50);
});

test('internal pins never reach the client (AC-F04-05)', function () {
    [$project, $stage, $version, $cookie, $member] = reviewedDesign();

    $this->actingAs($member)
        ->post(route('stages.pins.store', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'designVersion' => $version->id]), pinInput($version, ['note' => 'Cek struktur kolom internal']))
        ->assertSessionHasNoErrors();

    $pin = RevisionPin::query()->sole();

    expect($pin->is_internal)->toBeTrue()
        ->and($stage->refresh()->status)->toBe(StageStatus::AwaitingApproval)
        ->and($project->activityEvents()->where('type', ActivityType::PinCreated)->sole()->client_visible)->toBeFalse();

    $response = $this->withCookie(TrackerSession::COOKIE, $cookie)->get(route('tracker.design', ['code' => $project->code, 'stage' => $stage->id]));

    $response->assertInertia(fn (Assert $page) => $page->has('pins', 0));
    expect(json_encode($response->viewData('page')['props']))->not->toContain('struktur kolom');

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(route('tracker.pins.messages', ['code' => $project->code, 'pin' => $pin->id]), ['body' => 'halo'])
        ->assertNotFound();
});

test('the studio answers a pin and a decline needs a reason (DRV-018)', function () {
    [$project, $stage, $version, , $member] = reviewedDesign();
    $pin = RevisionPin::factory()->create(['design_version_id' => $version->id]);
    $url = route('stages.pins.status', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'revisionPin' => $pin->id]);

    $this->actingAs($member)->patch($url, ['status' => 'declined', 'reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($member)->patch($url, ['status' => 'in_progress'])->assertSessionHasNoErrors();
    $this->actingAs($member)->patch($url, ['status' => 'declined', 'reason' => 'Struktur tidak memungkinkan'])->assertSessionHasNoErrors();

    expect($pin->refresh()->status)->toBe(PinStatus::Declined)
        ->and($pin->decline_reason)->toBe('Struktur tidak memungkinkan')
        ->and($project->activityEvents()->where('type', ActivityType::PinStatusChanged)->latest('id')->first()->sentence())->toContain('ditolak: Struktur tidak memungkinkan');
});

test('publishing links done pins as answered and locks them (AC-F04-02, D-005)', function () {
    [$project, $stage, $v1, $cookie, $member] = reviewedDesign();
    $done = RevisionPin::factory()->status(PinStatus::Done)->create(['design_version_id' => $v1->id]);
    $declined = RevisionPin::factory()->status(PinStatus::Declined)->create(['design_version_id' => $v1->id, 'decline_reason' => 'Tidak bisa']);
    $stage->update(['status' => StageStatus::InProgress]);
    $v2 = DesignVersion::factory()->create(['stage_id' => $stage->id]);

    $this->actingAs($member)
        ->post(route('stages.versions.publish', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'designVersion' => $v2->id]), ['change_note' => 'Atap diubah'])
        ->assertSessionHasNoErrors();

    expect($done->refresh()->answered_in_version_id)->toBe($v2->id)
        ->and($declined->refresh()->answered_in_version_id)->toBeNull();

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(route('tracker.pins.reopen', ['code' => $project->code, 'pin' => $done->id]), ['body' => 'Belum sesuai'])
        ->assertForbidden();
});

test('the client reopens an answered pin and withdraws an open one (DRV-019, DRV-020)', function () {
    [$project, $stage, $version, $cookie] = reviewedDesign();
    $mine = fn (PinStatus $status) => RevisionPin::factory()->status($status)->create([
        'design_version_id' => $version->id,
        'client_id' => $project->client_id,
    ]);
    $declined = $mine(PinStatus::Declined);
    $open = $mine(PinStatus::Open);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(route('tracker.pins.reopen', ['code' => $project->code, 'pin' => $declined->id]), ['body' => 'Mohon dipertimbangkan lagi'])
        ->assertSessionHasNoErrors();
    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(route('tracker.pins.withdraw', ['code' => $project->code, 'pin' => $open->id]))
        ->assertSessionHasNoErrors();

    expect($declined->refresh()->status)->toBe(PinStatus::Open)
        ->and($declined->messages()->sole()->body)->toBe('Mohon dipertimbangkan lagi')
        ->and($open->refresh()->status)->toBe(PinStatus::Withdrawn);
});

test('a client cannot touch another client\'s pin', function () {
    [$project, , $version, $cookie] = reviewedDesign();
    $other = RevisionPin::factory()->create(['design_version_id' => $version->id, 'client_id' => null]);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(route('tracker.pins.withdraw', ['code' => $project->code, 'pin' => $other->id]))
        ->assertForbidden();
});

test('approving anyway withdraws open pins and records the version (AC-F04-04, DRV-024)', function () {
    [$project, $stage, $version] = reviewedDesign();
    $pin = RevisionPin::factory()->create(['design_version_id' => $version->id, 'client_id' => $project->client_id]);
    $stage->update(['status' => StageStatus::InProgress]);
    $stage->load('project.client');

    $approval = app(ChangeStageStatus::class)->approve($stage, $stage->project->client, $stage->approvalStatement(), '203.0.113.7', null);

    expect($pin->refresh()->status)->toBe(PinStatus::Withdrawn)
        ->and($approval->design_version_id)->toBe($version->id)
        ->and($version->refresh()->status)->toBe(DesignVersionStatus::Approved)
        ->and($stage->refresh()->status)->toBe(StageStatus::Completed);
});

test('pins are listed with their thread to the studio, filtered by project', function () {
    [$project, $stage, $version, , $member] = reviewedDesign();
    RevisionPin::factory()->create(['design_version_id' => $version->id]);

    $this->actingAs($member)
        ->get(route('stages.design', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id]))
        ->assertInertia(fn (Assert $page) => $page->has('pins', 1)->where('pins.0.number', 1)->where('canPin', true));

    $otherStage = Stage::factory()->create(['kind' => StageKind::Design]);
    expect($otherStage->revisionPins()->count())->toBe(0);
});
