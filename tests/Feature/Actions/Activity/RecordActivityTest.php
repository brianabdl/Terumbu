<?php

use App\Actions\Activity\RecordActivity;
use App\Enums\ActivityCategory;
use App\Enums\ActivityType;
use App\Enums\ActorType;
use App\Enums\TeamRole;
use App\Models\ActivityEvent;
use App\Models\Project;
use App\Models\User;

test('names a team member by first name and role, never by email (ACT-002)', function () {
    $owner = User::factory()->withStudio()->create(['name' => 'Sri Rahayu']);
    $project = Project::factory()->forStudio($owner->currentTeam)->create(['title' => 'Rumah tinggal Cempaka']);

    $event = app(RecordActivity::class)->handle($project, ActivityType::ProjectCreated, ['title' => $project->title], $project, $owner);

    expect($event->actor_type)->toBe(ActorType::Member)
        ->and($event->actor_id)->toBe($owner->id)
        ->and($event->actor_name)->toBe('Sri (Pemilik)')
        ->and($event->sentence())->toBe('Sri (Pemilik) membuat proyek Rumah tinggal Cempaka')
        ->and($event->sentence())->not->toContain($owner->email);
});

test('names the client and the system as themselves (ACT-008)', function () {
    $project = Project::factory()->create();
    $project->client->update(['name' => 'Hendra Wijaya']);

    $byClient = app(RecordActivity::class)->handle($project, ActivityType::ProjectResumed, actor: $project->client);
    $bySystem = app(RecordActivity::class)->handle($project, ActivityType::ProjectCompleted);

    expect($byClient->actor_type)->toBe(ActorType::Client)
        ->and($byClient->actor_name)->toBe('Hendra Wijaya')
        ->and($bySystem->actor_type)->toBe(ActorType::System)
        ->and($bySystem->actor_name)->toBe('Sistem');
});

test('stores the category, client visibility and subject of the event type', function () {
    $project = Project::factory()->create();

    $event = app(RecordActivity::class)->handle($project, ActivityType::ProjectCodeRotated, subject: $project);

    expect($event->category)->toBe(ActivityCategory::Project)
        ->and($event->client_visible)->toBeFalse()
        ->and($event->subject->is($project))->toBeTrue();
});

test('keeps reading the same after the project and the member change (AC-F13-01)', function () {
    $owner = User::factory()->withStudio()->create(['name' => 'Sri Rahayu']);
    $studio = $owner->currentTeam;
    $member = User::factory()->create(['name' => 'Dimas Pratama']);
    $studio->members()->attach($member, ['role' => TeamRole::Member->value]);
    $project = Project::factory()->forStudio($studio)->create(['title' => 'Rumah tinggal Cempaka']);

    $event = app(RecordActivity::class)->handle($project, ActivityType::ProjectCreated, ['title' => $project->title], actor: $member);

    $project->update(['title' => 'Rumah tinggal Cempaka 2']);
    $member->update(['name' => 'Dimas P.']);
    $studio->members()->detach($member);

    expect($event->fresh()->sentence())->toBe('Dimas (Anggota) membuat proyek Rumah tinggal Cempaka');
});

test('cannot be changed or removed once written (ACT-003)', function (string $operation) {
    $event = ActivityEvent::factory()->create();

    match ($operation) {
        'update' => $event->update(['actor_name' => 'Orang lain']),
        'delete' => $event->delete(),
    };
})->with(['update', 'delete'])->throws(LogicException::class);

test('shows the client only client-visible events, newest first (ACT-005, ACT-006)', function () {
    $project = Project::factory()->create();
    $record = app(RecordActivity::class);

    $this->travelTo(now()->subDay());
    $created = $record->handle($project, ActivityType::ProjectCreated, ['title' => $project->title]);
    $this->travelBack();
    $rotated = $record->handle($project, ActivityType::ProjectCodeRotated);
    $resumed = $record->handle($project, ActivityType::ProjectResumed);

    $visible = $project->activityEvents()->clientVisible()->newestFirst()->pluck('id')->all();

    expect($visible)->toBe([$resumed->id, $created->id])
        ->and($visible)->not->toContain($rotated->id);
});
