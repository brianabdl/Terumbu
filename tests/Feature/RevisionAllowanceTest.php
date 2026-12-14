<?php

use App\Enums\ActivityType;
use App\Enums\PinStatus;
use App\Enums\RoundType;
use App\Enums\StageStatus;
use App\Enums\TeamRole;
use App\Models\DesignVersion;
use App\Models\RevisionPin;
use App\Models\TrackerSession;
use App\Models\User;
use App\Support\RevisionRounds;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('local'));

function publishDraft($test, $member, $project, $stage, ?string $note = null): DesignVersion
{
    $draft = DesignVersion::factory()->create(['stage_id' => $stage->id]);
    $stage->update(['status' => StageStatus::InProgress]);

    $test->actingAs($member)
        ->post(route('stages.versions.publish', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'designVersion' => $draft->id]), ['change_note' => $note])
        ->assertSessionHasNoErrors();

    return $draft->refresh();
}

test('rounds are counted from what each version answered (AC-F05-01)', function () {
    [$member, $project, $stage] = designStage();

    $v1 = publishDraft($this, $member, $project, $stage);
    RevisionPin::factory()->status(PinStatus::Done)->create(['design_version_id' => $v1->id, 'number' => 1]);
    RevisionPin::factory()->status(PinStatus::Done)->create(['design_version_id' => $v1->id, 'number' => 2]);
    $v2 = publishDraft($this, $member, $project, $stage, 'Atap diubah');
    $v3 = publishDraft($this, $member, $project, $stage, 'Perapihan gambar');

    expect($v1->round_type)->toBeNull()
        ->and($v2->round_type)->toBe(RoundType::Round)
        ->and($v3->round_type)->toBe(RoundType::Studio)
        ->and(RevisionRounds::for($stage->refresh()))->toMatchArray(['used' => 1, 'left' => 2, 'allowance' => 3])
        ->and(RevisionRounds::for($stage)['label'])->toBe('Revisi: 1 dari 3 terpakai');
});

test('a version answering only additional work is an extra round that costs no allowance (RVA-011)', function () {
    [$member, $project, $stage] = designStage();
    $v1 = publishDraft($this, $member, $project, $stage);
    RevisionPin::factory()->status(PinStatus::Done)->create(['design_version_id' => $v1->id, 'is_additional_work' => true, 'additional_work_outcome' => 'waived']);
    $v2 = publishDraft($this, $member, $project, $stage, 'Tambahan balkon');

    expect($v2->round_type)->toBe(RoundType::Additional)
        ->and(RevisionRounds::for($stage->refresh()))->toMatchArray(['used' => 0, 'left' => 3, 'additional' => 1])
        ->and(RevisionRounds::for($stage)['label'])->toBe('Revisi: 0 dari 3 terpakai + 1 tambahan');
});

test('the team sees the impact before publishing (RVA-004)', function () {
    [$member, $project, $stage] = designStage();
    $v1 = publishDraft($this, $member, $project, $stage);
    RevisionPin::factory()->status(PinStatus::Done)->count(0)->create();
    foreach ([1, 2, 3] as $number) {
        RevisionPin::factory()->status(PinStatus::Done)->create(['design_version_id' => $v1->id, 'number' => $number]);
    }
    $stage->update(['status' => StageStatus::InProgress]);
    DesignVersion::factory()->create(['stage_id' => $stage->id]);

    $this->actingAs($member)
        ->get(route('stages.design', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id]))
        ->assertInertia(fn (Assert $page) => $page->where('impact', 'Versi ini menjawab 3 pin dan memakai 1 putaran revisi. Sisa setelah ini: 2 dari 3.'));
});

test('with no rounds left the client must confirm additional work (AC-F05-02)', function () {
    [$member, $project, $stage] = designStage(StageStatus::AwaitingApproval);
    $stage->update(['revision_allowance' => 0]);
    $version = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    [, $token] = TrackerSession::start($project);
    $cookie = json_encode([$token]);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(clientPinRoute($project, $stage), pinInput($version))
        ->assertSessionHasErrors(['allowance' => 'Jatah revisi sudah habis. Revisi ini dicatat sebagai pekerjaan tambahan dan studio bisa mengenakan biaya.']);

    expect(RevisionPin::query()->count())->toBe(0);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(clientPinRoute($project, $stage), pinInput($version, ['confirm_additional' => true]))
        ->assertSessionHasNoErrors();

    $pin = RevisionPin::query()->sole();

    expect($pin->is_additional_work)->toBeTrue()
        ->and($pin->additional_work_outcome)->toBe('pending')
        ->and($project->activityEvents()->where('type', ActivityType::AdditionalWorkFlagged)->count())->toBe(1);
});

test('a pending additional-work pin cannot move on until decided (AC-F05-04)', function () {
    [$member, $project, $stage] = designStage(StageStatus::InProgress);
    $version = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    $pin = RevisionPin::factory()->create(['design_version_id' => $version->id, 'is_additional_work' => true, 'additional_work_outcome' => 'pending']);
    $url = route('stages.pins.status', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'revisionPin' => $pin->id]);

    $this->actingAs($member)->patch($url, ['status' => 'done'])
        ->assertSessionHasErrors(['status' => 'Putuskan dulu pekerjaan tambahan ini: tagih, gratiskan atau tolak.']);
    $this->actingAs($member)->patch($url, ['status' => 'in_progress'])->assertSessionHasErrors('status');
});

test('only owners and admins decide additional work (RVA-008)', function () {
    [$member, $project, $stage] = designStage(StageStatus::InProgress);
    $version = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    $pin = RevisionPin::factory()->create(['design_version_id' => $version->id, 'is_additional_work' => true, 'additional_work_outcome' => 'pending']);
    $url = route('stages.pins.decision', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'revisionPin' => $pin->id]);

    $this->actingAs($member)->post($url, ['decision' => 'waive'])->assertForbidden();

    $admin = User::factory()->create();
    $project->team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $this->actingAs($admin)->post($url, ['decision' => 'decline', 'reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($admin)->post($url, ['decision' => 'waive'])->assertSessionHasNoErrors();

    expect($pin->refresh()->additional_work_outcome)->toBe('waived')
        ->and($pin->status)->toBe(PinStatus::Open)
        ->and($project->activityEvents()->where('type', ActivityType::AdditionalWorkDecided)->sole()->client_visible)->toBeTrue();

    $this->actingAs($member)->patch(route('stages.pins.status', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'revisionPin' => $pin->id]), ['status' => 'done'])
        ->assertSessionHasNoErrors();
});

test('declining additional work closes the pin with the reason', function () {
    [, $project, $stage] = designStage(StageStatus::InProgress);
    $version = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    $pin = RevisionPin::factory()->create(['design_version_id' => $version->id, 'is_additional_work' => true, 'additional_work_outcome' => 'pending']);
    $owner = $project->team->owner();

    $this->actingAs($owner)
        ->post(route('stages.pins.decision', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'revisionPin' => $pin->id]), ['decision' => 'decline', 'reason' => 'Di luar lingkup kontrak'])
        ->assertSessionHasNoErrors();

    expect($pin->refresh()->status)->toBe(PinStatus::Declined)
        ->and($pin->additional_work_outcome)->toBe('declined')
        ->and($pin->decline_reason)->toBe('Di luar lingkup kontrak');
});

test('owners and admins change the allowance with a reason, never below rounds used (RVA-001)', function () {
    [$member, $project, $stage] = designStage();
    $v1 = publishDraft($this, $member, $project, $stage);
    RevisionPin::factory()->status(PinStatus::Done)->create(['design_version_id' => $v1->id, 'number' => 1]);
    publishDraft($this, $member, $project, $stage, 'Atap diubah');
    $url = route('stages.allowance', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id]);
    $owner = $project->team->owner();

    $this->actingAs($member)->patch($url, ['allowance' => 5, 'reason' => 'Tambah'])->assertForbidden();
    $this->actingAs($owner)->patch($url, ['allowance' => 5, 'reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($owner)->patch($url, ['allowance' => 0, 'reason' => 'Kurangi'])
        ->assertSessionHasErrors(['allowance' => 'Jatah tidak bisa lebih kecil dari putaran yang sudah terpakai (1).']);
    $this->actingAs($owner)->patch($url, ['allowance' => 5, 'reason' => 'Klien minta tambahan'])->assertSessionHasNoErrors();

    expect($stage->refresh()->revision_allowance)->toBe(5)
        ->and($project->activityEvents()->where('type', ActivityType::AllowanceChanged)->sole()->sentence())
        ->toContain('dari 3 ke 5 putaran: Klien minta tambahan');
});

test('the tracker design page reports rounds used (RVA-006)', function () {
    [, $project, $stage] = designStage(StageStatus::AwaitingApproval);
    DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    [, $token] = TrackerSession::start($project);

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.design', ['code' => $project->code, 'stage' => $stage->id]))
        ->assertInertia(fn (Assert $page) => $page->where('rounds.label', 'Revisi: 0 dari 3 terpakai')->where('rounds.left', 3));
});
