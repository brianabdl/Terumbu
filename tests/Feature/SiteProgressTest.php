<?php

use App\Enums\ActivityType;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Enums\TeamRole;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageUpdate;
use App\Models\TrackerSession;
use App\Models\User;
use App\Support\StageTimeline;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('local'));

/**
 * A project with a started construction stage, and a studio member, admin and owner.
 *
 * @return array{0: Project, 1: Stage, 2: array<string, User>}
 */
function siteProject(StageStatus $status = StageStatus::InProgress): array
{
    [$project, , $users] = planProject();
    $stage = Stage::factory()->create([
        'project_id' => $project->id,
        'position' => 9,
        'name' => 'Struktur lapangan',
        'kind' => StageKind::Construction,
        'status' => $status,
    ]);

    return [$project, $stage, $users];
}

function siteRoute(string $name, Project $project, Stage $stage, array $extra = []): string
{
    return route($name, ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, ...$extra]);
}

test('the phone posts the note first and then each photo alone (AC-F08-01, SIT-006)', function () {
    [$project, $stage, $users] = siteProject();
    $json = ['Accept' => 'application/json'];

    $created = $this->actingAs($users['member'])
        ->postJson(siteRoute('stages.updates.store', $project, $stage), ['note' => 'Pondasi selesai dicor.', 'happened_on' => now()->toDateString(), 'photo_count' => 3])
        ->assertCreated();

    $update = StageUpdate::query()->findOrFail($created->json('id'));

    foreach (['a', 'b'] as $name) {
        $this->actingAs($users['member'])
            ->post(siteRoute('stages.updates.photos.store', $project, $stage, ['update' => $update->id]), ['photo' => UploadedFile::fake()->image("{$name}.jpg", 1600, 1200)], $json)
            ->assertCreated();
    }

    $this->actingAs($users['member'])
        ->post(siteRoute('stages.updates.photos.store', $project, $stage, ['update' => $update->id]), ['photo' => UploadedFile::fake()->createWithContent('rusak.jpg', 'bukan gambar')], $json)
        ->assertUnprocessable();

    $this->actingAs($users['member'])
        ->post(siteRoute('stages.updates.photos.store', $project, $stage, ['update' => $update->id]), ['photo' => UploadedFile::fake()->image('c.jpg')], $json)
        ->assertCreated();

    expect($update->refresh()->note)->toBe('Pondasi selesai dicor.')
        ->and($update->photos()->count())->toBe(3)
        ->and($project->activityEvents()->where('type', ActivityType::SiteUpdatePosted)->sole()->sentence())
        ->toEndWith('mengirim kabar lapangan untuk tahap Struktur lapangan (3 foto)');
});

test('a site update cannot be dated tomorrow (AC-F08-03)', function () {
    [$project, $stage, $users] = siteProject();

    $this->actingAs($users['member'])
        ->postJson(siteRoute('stages.updates.store', $project, $stage), ['note' => 'Besok', 'happened_on' => now('Asia/Jakarta')->addDay()->toDateString(), 'photo_count' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['happened_on' => 'Tanggal kabar tidak boleh setelah hari ini.']);

    expect(StageUpdate::query()->count())->toBe(0);
});

test('a construction stage must be started and a site update needs a photo (SIT-001)', function () {
    [$project, $pending, $users] = siteProject(StageStatus::Pending);
    $started = Stage::factory()->create(['project_id' => $project->id, 'position' => 10, 'kind' => StageKind::Construction, 'status' => StageStatus::InProgress]);

    $this->actingAs($users['member'])
        ->postJson(siteRoute('stages.updates.store', $project, $pending), ['note' => 'Halo', 'photo_count' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['note' => 'Mulai tahap ini dulu untuk menambah kabar lapangan.']);

    $this->actingAs($users['member'])
        ->postJson(siteRoute('stages.updates.store', $project, $started), ['note' => 'Tanpa foto', 'photo_count' => 0])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photos' => 'Tambahkan minimal satu foto lapangan.']);
});

test('no more than 10 photos in one update', function () {
    [$project, $stage, $users] = siteProject();
    $update = StageUpdate::factory()->create(['stage_id' => $stage->id, 'user_id' => $users['member']->id]);

    foreach (range(1, 10) as $number) {
        $this->actingAs($users['member'])
            ->post(siteRoute('stages.updates.photos.store', $project, $stage, ['update' => $update->id]), ['photo' => UploadedFile::fake()->image("{$number}.jpg", 40, 40)], ['Accept' => 'application/json'])
            ->assertCreated();
    }

    $this->actingAs($users['member'])
        ->post(siteRoute('stages.updates.photos.store', $project, $stage, ['update' => $update->id]), ['photo' => UploadedFile::fake()->image('11.jpg', 40, 40)], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo' => 'Maksimal 10 foto per kabar.']);
});

test('the client sees site updates grouped under their stage, newest day first (AC-F08-02)', function () {
    [$project, $structure, $users] = siteProject();
    $architecture = Stage::factory()->create(['project_id' => $project->id, 'position' => 10, 'name' => 'Pekerjaan arsitektur', 'kind' => StageKind::Construction, 'status' => StageStatus::InProgress]);
    StageUpdate::factory()->create(['stage_id' => $structure->id, 'note' => 'Lama', 'happened_on' => '2027-02-01']);
    StageUpdate::factory()->create(['stage_id' => $structure->id, 'note' => 'Baru', 'happened_on' => '2027-02-10']);
    StageUpdate::factory()->create(['stage_id' => $architecture->id, 'note' => 'Dinding', 'happened_on' => '2027-02-05']);
    [, $token] = TrackerSession::start($project);

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.show', ['code' => $project->code]))
        ->assertInertia(function (Assert $page) {
            $stages = collect($page->toArray()['props']['stages']);
            $structure = $stages->firstWhere('name', 'Struktur lapangan');
            $architecture = $stages->firstWhere('name', 'Pekerjaan arsitektur');

            expect(collect($structure['updates'])->pluck('note')->all())->toBe(['Baru', 'Lama'])
                ->and($structure['latestUpdateOn'])->toBe('2027-02-10')
                ->and(collect($architecture['updates'])->pluck('note')->all())->toBe(['Dinding']);
        });
});

test('a poster and owners and admins edit with history, members cannot edit others (SIT-004)', function () {
    CarbonImmutable::setTestNow('2027-02-12 03:00:00');
    [$project, $stage, $users] = siteProject();
    $other = User::factory()->create();
    $project->team->members()->attach($other, ['role' => TeamRole::Member->value]);
    $update = StageUpdate::factory()->create(['stage_id' => $stage->id, 'user_id' => $users['member']->id, 'note' => 'Awal', 'happened_on' => '2027-02-10']);
    $url = siteRoute('stages.updates.update', $project, $stage, ['update' => $update->id]);

    $this->actingAs($other)->patch($url, ['note' => 'Curang', 'happened_on' => '2027-02-10'])->assertForbidden();
    $this->actingAs($users['member'])->patch($url, ['note' => 'Diperbaiki', 'happened_on' => '2027-02-11'])->assertSessionHasNoErrors();
    $this->actingAs($users['admin'])->patch($url, ['note' => 'Diperbaiki admin', 'happened_on' => '2027-02-11'])->assertSessionHasNoErrors();

    $update->refresh();

    expect($update->note)->toBe('Diperbaiki admin')
        ->and($update->edited_at)->not->toBeNull()
        ->and($update->edits()->pluck('previous_note')->all())->toBe(['Diperbaiki', 'Awal'])
        ->and($project->activityEvents()->where('type', ActivityType::SiteUpdateEdited)->count())->toBe(2);

    $this->actingAs($users['owner'])
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page->has('stages.'.($project->stages()->count() - 1).'.updates.0.edits', 2));
});

test('hiding removes an update from the client but keeps it for the studio (SIT-005)', function () {
    [$project, $stage, $users] = siteProject();
    $update = StageUpdate::factory()->create(['stage_id' => $stage->id, 'note' => 'Salah proyek']);
    $url = siteRoute('stages.updates.hide', $project, $stage, ['update' => $update->id]);

    $this->actingAs($users['member'])->post($url, ['reason' => 'Salah'])->assertForbidden();
    $this->actingAs($users['admin'])->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($users['admin'])->post($url, ['reason' => 'Foto proyek lain'])->assertSessionHasNoErrors();

    $event = $project->activityEvents()->where('type', ActivityType::SiteUpdateHidden)->sole();
    [, $token] = TrackerSession::start($project);

    expect($event->client_visible)->toBeFalse()
        ->and(collect(StageTimeline::for($project)[count(StageTimeline::for($project)) - 1]['updates']))->toHaveCount(0)
        ->and(collect(StageTimeline::for($project, $users['owner'])[count(StageTimeline::for($project, $users['owner'])) - 1]['updates'])->first()['hidden']['reason'])->toBe('Foto proyek lain');

    $response = $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))->get(route('tracker.show', ['code' => $project->code]));
    expect(json_encode($response->viewData('page')['props']))->not->toContain('Salah proyek')->not->toContain('Foto proyek lain');
});

test('a construction stage with updates offers the site update WhatsApp message (SIT, F10)', function () {
    [$project, $stage, $users] = siteProject();
    StageUpdate::factory()->create(['stage_id' => $stage->id]);

    $this->actingAs($users['member'])
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(function (Assert $page) use ($stage) {
            $message = collect($page->toArray()['props']['share']['messages'])->firstWhere('key', "site_update:{$stage->id}");

            expect($message['text'])->toContain('Struktur lapangan')->not->toMatch('/\{\w+\}/');
        });
});
