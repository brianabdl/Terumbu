<?php

use App\Enums\ActivityType;
use App\Enums\ProjectStatus;
use App\Enums\StageStatus;
use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A studio created the way the app creates one, with a person in the role.
 *
 * @return array{0: User, 1: Team}
 */
function projectStudio(TeamRole $role = TeamRole::Owner): array
{
    $owner = User::factory()->withStudio()->create();
    $studio = $owner->currentTeam;

    if ($role === TeamRole::Owner) {
        return [$owner, $studio];
    }

    $user = User::factory()->create();
    $studio->members()->attach($user, ['role' => $role->value]);

    return [$user, $studio];
}

/**
 * @return array<string, mixed>
 */
function projectInput(Team $studio, array $overrides = []): array
{
    return [
        'client_name' => 'Hendra Wijaya',
        'client_whatsapp' => '0812-3456-7890',
        'client_consent' => true,
        'title' => 'Rumah tinggal Cempaka',
        'type' => 'new_house',
        'address' => 'Jl. Cempaka No. 12',
        'city' => 'Malang',
        'value' => 500_000_000,
        'start_date' => '2027-01-04',
        'target_date' => '2027-09-30',
        'stage_template_id' => $studio->stageTemplates()->value('id'),
        ...$overrides,
    ];
}

function projectRoute(string $name, Project $project): string
{
    return route($name, ['current_team' => $project->team->slug, 'project' => $project->id]);
}

test('an admin creates a project with its template stages (AC-F02-01)', function () {
    [$admin, $studio] = projectStudio(TeamRole::Admin);

    $response = $this->actingAs($admin)->post(route('projects.store', ['current_team' => $studio->slug]), projectInput($studio));

    $project = $studio->projects()->sole();

    $response->assertRedirect(projectRoute('projects.show', $project));

    expect($project->status)->toBe(ProjectStatus::Active)
        ->and($project->code)->toMatch('/^TRB-[23456789ABCDEFGHJKMNPQRSTUVWXYZ]{4}$/')
        ->and($project->stages)->toHaveCount(8)
        ->and($project->stages->every(fn ($stage) => $stage->status === StageStatus::Pending))->toBeTrue()
        ->and($project->client->whatsapp_number)->toBe('+6281234567890')
        ->and($project->client->consented_at)->not->toBeNull()
        ->and($project->activityEvents()->where('type', ActivityType::ProjectCreated)->count())->toBe(1);
});

test('a returning client is reused by choosing them', function () {
    [$owner, $studio] = projectStudio();
    $client = Client::factory()->create(['team_id' => $studio->id]);

    $this->actingAs($owner)->post(
        route('projects.store', ['current_team' => $studio->slug]),
        projectInput($studio, ['client_id' => $client->id, 'client_name' => null, 'client_whatsapp' => null, 'client_consent' => null]),
    )->assertSessionHasNoErrors();

    expect($studio->projects()->sole()->client_id)->toBe($client->id)
        ->and($studio->clients()->count())->toBe(1);
});

test('a known number typed as a new client points to the stored client', function () {
    [$owner, $studio] = projectStudio();
    Client::factory()->create(['team_id' => $studio->id, 'name' => 'Hendra Wijaya', 'whatsapp_number' => '+6281234567890']);

    $this->actingAs($owner)
        ->post(route('projects.store', ['current_team' => $studio->slug]), projectInput($studio, ['client_name' => 'Pak Hendra']))
        ->assertSessionHasErrors(['client_whatsapp' => 'Nomor ini sudah terdaftar atas nama Hendra Wijaya. Pilih dari daftar klien lama.']);
});

test('rejects project input that breaks the rules (PRJ-005, PRJ-006)', function (array $input, string $field, string $message) {
    [$owner, $studio] = projectStudio();

    $this->actingAs($owner)
        ->post(route('projects.store', ['current_team' => $studio->slug]), projectInput($studio, $input))
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'target before start' => [['target_date' => '2027-01-01'], 'target_date', 'Target selesai harus sama atau setelah tanggal mulai.'],
    'value too small' => [['value' => 999_999], 'value', 'Nilai proyek antara Rp1.000.000 dan Rp100.000.000.000.'],
    'no consent' => [['client_consent' => false], 'client_consent', 'Pastikan klien setuju datanya dicatat di Terumbu.'],
    'landline client' => [['client_whatsapp' => '0341 123456'], 'client_whatsapp', 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.'],
]);

test('members cannot create projects (03)', function () {
    [$member, $studio] = projectStudio(TeamRole::Member);

    $this->actingAs($member)
        ->post(route('projects.store', ['current_team' => $studio->slug]), projectInput($studio))
        ->assertForbidden();
});

test('changing the template later leaves the project stages alone (AC-F03-04)', function () {
    [$owner, $studio] = projectStudio();
    $this->actingAs($owner)->post(route('projects.store', ['current_team' => $studio->slug]), projectInput($studio));

    $studio->stageTemplates()->sole()->stages()->where('position', 3)->update(['name' => 'Desain 3D eksterior']);

    expect($studio->projects()->sole()->stages()->where('position', 3)->value('name'))->toBe('Desain 3D');
});

test('lists late projects, including those on hold (PRJ-008, D-026)', function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01'));
    [$owner, $studio] = projectStudio();
    $late = Project::factory()->forStudio($studio)->create(['target_date' => '2027-02-01']);
    $heldLate = Project::factory()->forStudio($studio)->create(['target_date' => '2027-02-15', 'status' => ProjectStatus::OnHold]);
    Project::factory()->forStudio($studio)->create(['target_date' => '2027-06-01']);

    $this->actingAs($owner)
        ->get(route('projects.index', ['current_team' => $studio->slug, 'status' => 'late']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/index')
            ->has('projects.data', 2)
            ->where('projects.data.0.id', $late->id)
            ->where('projects.data.0.isLate', true)
            ->where('projects.data.1.id', $heldLate->id)
            ->where('filters.2.key', 'late')
            ->where('filters.2.count', 2));
});

test('searches projects by client name or code', function () {
    [$owner, $studio] = projectStudio();
    $match = Project::factory()->forStudio($studio)->create();
    $match->client->update(['name' => 'Hendra Wijaya']);
    Project::factory()->forStudio($studio)->create();

    foreach (['hendra', strtolower($match->code)] as $search) {
        $this->actingAs($owner)
            ->get(route('projects.index', ['current_team' => $studio->slug, 'q' => $search]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('projects.data', 1)
                ->where('projects.data.0.id', $match->id));
    }
});

test('another studio\'s projects are neither listed nor reachable (invariant 5)', function () {
    [$owner, $studio] = projectStudio();
    [, $otherStudio] = projectStudio();
    $foreign = Project::factory()->forStudio($otherStudio)->create();

    $this->actingAs($owner)
        ->get(route('projects.index', ['current_team' => $studio->slug]))
        ->assertInertia(fn (Assert $page) => $page->has('projects.data', 0));

    $this->actingAs($owner)
        ->get(route('projects.show', ['current_team' => $studio->slug, 'project' => $foreign->id]))
        ->assertNotFound();
});

test('the project page shows stages and history', function () {
    [$owner, $studio] = projectStudio();
    $this->actingAs($owner)->post(route('projects.store', ['current_team' => $studio->slug]), projectInput($studio));
    $project = $studio->projects()->sole();

    $this->actingAs($owner)
        ->get(projectRoute('projects.show', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/show')
            ->where('project.progress', ['done' => 0, 'total' => 8])
            ->has('stages', 8)
            ->where('history.data.0.type', 'project.created')
            ->where('can.update', true)
            ->where('can.cancel', true));
});

test('only owners cancel, with a reason, and the project becomes read-only (AC-F02-04)', function () {
    [$admin, $studio] = projectStudio(TeamRole::Admin);
    $owner = $studio->owner();
    $project = Project::factory()->forStudio($studio)->create();

    $this->actingAs($admin)
        ->post(projectRoute('projects.cancel', $project), ['reason' => 'Klien pindah kota'])
        ->assertForbidden();

    $this->actingAs($owner)
        ->post(projectRoute('projects.cancel', $project), ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Tulis alasannya. Klien akan membacanya di riwayat proyek.']);

    $this->actingAs($owner)
        ->post(projectRoute('projects.cancel', $project), ['reason' => 'Klien pindah kota'])
        ->assertSessionHasNoErrors();

    $project->refresh();

    expect($project->status)->toBe(ProjectStatus::Cancelled)
        ->and($project->status_reason)->toBe('Klien pindah kota')
        ->and($project->cancelled_at)->not->toBeNull()
        ->and($project->activityEvents()->sole()->sentence())->toContain('membatalkan proyek: Klien pindah kota');

    $this->actingAs($owner)
        ->patch(projectRoute('projects.update', $project), ['title' => 'Baru', 'type' => 'other', 'address' => 'X', 'city' => 'Y'])
        ->assertForbidden();
});

test('putting on hold needs a reason and resuming clears it (PRJ-009)', function () {
    [$admin, $studio] = projectStudio(TeamRole::Admin);
    $project = Project::factory()->forStudio($studio)->create();

    $this->actingAs($admin)->post(projectRoute('projects.hold', $project), ['reason' => 'Menunggu IMB']);
    expect($project->fresh()->status)->toBe(ProjectStatus::OnHold);

    $this->actingAs($admin)->delete(projectRoute('projects.resume', $project));
    $project->refresh();

    expect($project->status)->toBe(ProjectStatus::Active)
        ->and($project->status_reason)->toBeNull()
        ->and($project->activityEvents()->pluck('type')->all())
        ->toBe([ActivityType::ProjectPutOnHold, ActivityType::ProjectResumed]);
});

test('a new target date or value is recorded with its reason for the client (PRJ-012, PRJ-013)', function () {
    [$admin, $studio] = projectStudio(TeamRole::Admin);
    $admin->update(['name' => 'Sri Rahayu']);
    $project = Project::factory()->forStudio($studio)->create(['target_date' => '2027-06-30', 'value' => 500_000_000]);

    $this->actingAs($admin)->patch(projectRoute('projects.target-date', $project), ['target_date' => '2027-08-31', 'reason' => 'Hujan deras']);
    $this->actingAs($admin)->patch(projectRoute('projects.value', $project), ['value' => 525_000_000, 'reason' => 'Tambah kanopi']);

    $project->refresh();
    $events = $project->activityEvents()->clientVisible()->get();

    expect($project->target_date->toDateString())->toBe('2027-08-31')
        ->and($project->value)->toBe(525_000_000)
        ->and($events->map->sentence()->all())->toBe([
            'Sri (Admin) mengubah target selesai dari 30 Jun 2027 ke 31 Agu 2027: Hujan deras',
            'Sri (Admin) mengubah nilai proyek dari Rp500.000.000 ke Rp525.000.000: Tambah kanopi',
        ]);
});

test('rotating the code retires the old one, kept out of the client history (PRJ-015)', function () {
    [$admin, $studio] = projectStudio(TeamRole::Admin);
    $project = Project::factory()->forStudio($studio)->create();
    $oldCode = $project->code;

    $this->actingAs($admin)->post(projectRoute('projects.rotate-code', $project));

    expect($project->fresh()->code)->not->toBe($oldCode)
        ->and($project->activityEvents()->clientVisible()->count())->toBe(0)
        ->and($project->activityEvents()->count())->toBe(1);
});

test('a studio with running projects cannot be deleted (F01 §4)', function () {
    [$owner, $studio] = projectStudio();
    Project::factory()->forStudio($studio)->create(['status' => ProjectStatus::OnHold]);

    $this->actingAs($owner)
        ->delete(route('teams.destroy', $studio), ['name' => $studio->name])
        ->assertSessionHasErrors(['name' => 'Studio ini masih punya proyek yang berjalan atau ditunda. Selesaikan atau batalkan proyeknya dulu.']);

    expect($studio->fresh()->trashed())->toBeFalse();
});
