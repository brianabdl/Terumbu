<?php

use App\Enums\ProjectStatus;
use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageUpdate;
use App\Models\StageUpdatePhoto;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A published studio with completed projects; each given as [target date,
 * completed at].
 *
 * @param  array<int, array{0: string, 1: string}>  $projects
 * @return array{0: Team, 1: User}
 */
function publishedStudio(array $projects): array
{
    $owner = User::factory()->withStudio(['name' => 'Studio Ruang Lapang'])->create();
    /** @var Team $studio */
    $studio = $owner->currentTeam;
    $studio->update(['profile_published_at' => now(), 'profile_headline' => 'Rumah tinggal yang tenang.', 'whatsapp_number' => '+6281111222333']);
    $client = Client::factory()->create(['team_id' => $studio->id, 'name' => 'Hendra Rahasia', 'whatsapp_number' => '+6281299988877']);

    foreach ($projects as [$target, $completed]) {
        Project::factory()->forStudio($studio)->create([
            'client_id' => $client->id,
            'address' => 'Jl. Kenanga Rahasia No. 9',
            'city' => 'Malang',
            'value' => 734_000_000,
            'status' => ProjectStatus::Completed,
            'target_date' => $target,
            'completed_at' => $completed,
        ]);
    }

    return [$studio, $owner];
}

test('a profile is private until the owner publishes it (AC-F12-01)', function () {
    $owner = User::factory()->withStudio()->create();

    $this->get(route('studio.profile', $owner->currentTeam->slug))->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('studio-missing'));
    $this->get(route('studio.profile', 'tidak-ada'))->assertNotFound();
});

test('the on-time rate is computed from records with its sample (AC-F12-02)', function () {
    [$studio] = publishedStudio([
        ['2027-03-01', '2027-02-20 03:00:00'],
        ['2027-03-01', '2027-03-01 10:00:00'],
        ['2027-03-01', '2027-02-01 03:00:00'],
        ['2027-03-01', '2027-03-05 03:00:00'],
    ]);

    $this->get(route('studio.profile', $studio->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studio-profile')
            ->where('record.completed', 4)
            ->where('record.onTime.value', 75)
            ->where('record.onTime.sample', 4)
            ->has('record.projects', 4));
});

test('no personal data, amount or site photo reaches the page (AC-F12-03)', function () {
    [$studio] = publishedStudio([['2027-03-01', '2027-02-20 03:00:00'], ['2027-03-01', '2027-02-21 03:00:00'], ['2027-03-01', '2027-02-22 03:00:00']]);
    $stage = Stage::factory()->create(['project_id' => $studio->projects()->value('id')]);
    $update = StageUpdate::factory()->create(['stage_id' => $stage->id]);
    StageUpdatePhoto::query()->create(['stage_update_id' => $update->id, 'position' => 1, 'path' => 'projects/9/site-photo.webp', 'thumbnail_path' => 'projects/9/site-thumb.webp', 'width' => 10, 'height' => 10]);

    $html = $this->get(route('studio.profile', $studio->slug))->getContent();

    expect($html)->not->toContain('Hendra Rahasia')
        ->not->toContain('6281299988877')
        ->not->toContain('Kenanga Rahasia')
        ->not->toContain('734000000')
        ->not->toContain('site-photo')
        ->toContain('og:title');
});

test('small samples say there is not enough data (AC-F12-04)', function () {
    [$studio] = publishedStudio([['2027-03-01', '2027-02-20 03:00:00'], ['2027-03-01', '2027-02-21 03:00:00']]);

    $this->get(route('studio.profile', $studio->slug))
        ->assertInertia(fn (Assert $page) => $page
            ->where('record.onTime.value', null)
            ->where('record.rounds.value', null)
            ->where('record.onTime.sample', 2));
});

test('only the owner publishes, and demo studios are labelled (REP-001, REP-009)', function () {
    [$studio, $owner] = publishedStudio([]);
    $admin = User::factory()->create();
    $studio->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $url = route('profile-settings.update', ['current_team' => $studio->slug]);

    $this->actingAs($admin)->patch($url, ['published' => false])->assertForbidden();
    $this->actingAs($admin)->get(route('profile-settings.edit', ['current_team' => $studio->slug]))->assertForbidden();
    $this->actingAs($owner)->patch($url, ['published' => false, 'headline' => ''])->assertSessionHasNoErrors();

    expect($studio->refresh()->profile_published_at)->toBeNull();
    $this->get(route('studio.profile', $studio->slug))->assertNotFound();

    $this->actingAs($owner)->patch($url, ['published' => true, 'headline' => 'Halo'])->assertSessionHasNoErrors();
    $studio->update(['is_demo' => true]);

    $this->get(route('studio.profile', $studio->slug))->assertInertia(fn (Assert $page) => $page->where('studio.isDemo', true));
});

test('the owner gives a completed project a public title (REP-005)', function () {
    [$studio, $owner] = publishedStudio([['2027-03-01', '2027-02-20 03:00:00']]);
    $project = $studio->projects()->first();

    $this->actingAs($owner)
        ->post(route('profile-settings.project', ['current_team' => $studio->slug, 'project' => $project->id]), ['public_title' => 'Rumah dengan teras kayu'])
        ->assertSessionHasNoErrors();

    $this->get(route('studio.profile', $studio->slug))
        ->assertInertia(fn (Assert $page) => $page->where('record.projects.0.title', 'Rumah dengan teras kayu')->where('record.projects.0.city', 'Malang'));
});
