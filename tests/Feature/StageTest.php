<?php

use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\ActorType;
use App\Enums\ProjectStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Enums\TeamRole;
use App\Models\Approval;
use App\Models\Client;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageUpdate;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A studio with a person in the given role and one active project whose
 * stages are described by the given states, in order.
 *
 * @param  array<int, array<string, mixed>>  $stages
 * @return array{0: User, 1: Project, 2: array<int, Stage>}
 */
function stageProject(array $stages, TeamRole $role = TeamRole::Member): array
{
    $owner = User::factory()->withStudio()->create();
    /** @var Team $studio */
    $studio = $owner->currentTeam;
    $user = $owner;

    if ($role !== TeamRole::Owner) {
        $user = User::factory()->create();
        $studio->members()->attach($user, ['role' => $role->value]);
    }

    $project = Project::factory()->forStudio($studio)->create(['title' => 'Rumah tinggal Cempaka']);

    $created = [];

    foreach ($stages as $index => $attributes) {
        $created[] = Stage::factory()->create([
            'project_id' => $project->id,
            'position' => $index + 1,
            ...$attributes,
        ]);
    }

    return [$user, $project, $created];
}

function stageRoute(string $name, Stage $stage): string
{
    return route($name, [
        'current_team' => $stage->project->team->slug,
        'project' => $stage->project_id,
        'stage' => $stage->id,
    ]);
}

function approveAsClient(Stage $stage, ?string $statement = null): Approval
{
    $stage->refresh()->load('project.client');

    return app(ChangeStageStatus::class)->approve(
        $stage,
        $stage->project->client,
        $statement ?? $stage->approvalStatement(),
        '203.0.113.7',
        'Mozilla/5.0 (Linux; Android 14)',
    );
}

$completed = ['status' => StageStatus::Completed, 'started_at' => now()->subWeek(), 'completed_at' => now()->subDay()];
$inProgress = ['status' => StageStatus::InProgress, 'started_at' => now()->subDay()];
$awaiting = ['status' => StageStatus::AwaitingApproval, 'requires_approval' => true, 'started_at' => now()->subDay()];

test('a pending stage cannot start before an earlier gated stage is approved (AC-F03-01)', function () use ($completed, $inProgress) {
    [$member, , $stages] = stageProject([
        $completed,
        ['name' => 'Konsep desain', 'requires_approval' => true, ...$inProgress],
        [],
    ]);

    $this->actingAs($member)
        ->post(stageRoute('stages.start', $stages[2]))
        ->assertSessionHasErrors(['stage' => 'Tahap ini bisa dimulai setelah "Konsep desain" disetujui klien.']);

    expect($stages[2]->refresh()->status)->toBe(StageStatus::Pending);
});

test('non-gated stages may run side by side (STG-006, STG-007)', function () use ($inProgress) {
    [$member, $project, $stages] = stageProject([$inProgress, []]);

    $this->actingAs($member)->post(stageRoute('stages.start', $stages[1]))->assertSessionHasNoErrors();

    expect($stages[1]->refresh()->status)->toBe(StageStatus::InProgress)
        ->and($stages[1]->started_at)->not->toBeNull()
        ->and($project->activityEvents()->where('type', ActivityType::StageStarted)->sole()->sentence())
        ->toContain('memulai tahap '.$stages[1]->name);
});

test('members finish non-gated stages and submit gated ones (STG-007)', function () use ($inProgress) {
    [$member, $project, $stages] = stageProject([
        $inProgress,
        ['requires_approval' => true, ...$inProgress],
        [],
    ]);

    $this->actingAs($member)->post(stageRoute('stages.complete', $stages[0]))->assertSessionHasNoErrors();
    $this->actingAs($member)->post(stageRoute('stages.submit', $stages[1]))->assertSessionHasNoErrors();

    expect($stages[0]->refresh()->status)->toBe(StageStatus::Completed)
        ->and($stages[0]->completed_at)->not->toBeNull()
        ->and($stages[1]->refresh()->status)->toBe(StageStatus::AwaitingApproval)
        ->and($project->activityEvents()->pluck('type')->all())
        ->toEqualCanonicalizing([ActivityType::StageCompleted, ActivityType::StageSubmitted]);
});

test('refuses the wrong way to finish a stage (STG-007, STG-008)', function (string $route, array $state, string $message) {
    [$member, , $stages] = stageProject([$state]);

    $this->actingAs($member)
        ->post(stageRoute($route, $stages[0]))
        ->assertSessionHasErrors(['stage' => $message]);
})->with([
    'gated stage marked done' => ['stages.complete', ['requires_approval' => true, 'status' => StageStatus::InProgress], 'Tahap ini selesai setelah klien menyetujuinya. Kirim ke klien untuk disetujui.'],
    'design stage submitted' => ['stages.submit', ['requires_approval' => true, 'kind' => StageKind::Design, 'status' => StageStatus::InProgress], 'Tahap desain dikirim ke klien dengan menerbitkan versi desain.'],
    'non-gated stage submitted' => ['stages.submit', ['status' => StageStatus::InProgress], 'Tahap ini tidak perlu persetujuan klien. Tandai selesai saja.'],
    'completed stage restarted (STG-010)' => ['stages.start', ['status' => StageStatus::Completed], ChangeStageStatus::STALE],
]);

test('an on-hold project blocks starting a stage with the hold reason (F03 §6)', function () {
    [$member, $project, $stages] = stageProject([[]]);
    $project->update(['status' => ProjectStatus::OnHold, 'status_reason' => 'Menunggu izin bangunan']);

    $this->actingAs($member)
        ->post(stageRoute('stages.start', $stages[0]))
        ->assertSessionHasErrors(['stage' => 'Proyek sedang ditunda: Menunggu izin bangunan. Tahap bisa dijalankan lagi setelah proyek dilanjutkan.']);
});

test('stages of a cancelled project or another studio cannot be worked on', function () {
    [$member, $project, $stages] = stageProject([[]]);
    $project->update(['status' => ProjectStatus::Cancelled, 'status_reason' => 'Klien pindah kota']);
    $outsider = User::factory()->withStudio()->create();

    $this->actingAs($member)->post(stageRoute('stages.start', $stages[0]))->assertForbidden();
    $this->actingAs($outsider)->post(stageRoute('stages.start', $stages[0]))->assertForbidden();
});

test('a stage of another project is not reachable through this one', function () {
    [$member, $project] = stageProject([[]]);
    $other = Stage::factory()->create();

    $this->actingAs($member)->post(route('stages.start', [
        'current_team' => $project->team->slug,
        'project' => $project->id,
        'stage' => $other->id,
    ]))->assertNotFound();
});

test('the client approval is recorded once with what they saw (AC-F03-02)', function () use ($completed, $awaiting) {
    [, $project, $stages] = stageProject([$completed, ['name' => 'Gambar kerja', ...$awaiting], []]);

    $approval = approveAsClient($stages[1]);
    $again = approveAsClient($stages[1]);

    expect($again->id)->toBe($approval->id)
        ->and(Approval::query()->count())->toBe(1)
        ->and($approval->statement)->toBe('Saya menyetujui Gambar kerja untuk proyek Rumah tinggal Cempaka.')
        ->and($approval->client_id)->toBe($project->client_id)
        ->and($approval->ip_address)->toBe('203.0.113.7')
        ->and($approval->user_agent)->toBe('Mozilla/5.0 (Linux; Android 14)')
        ->and($stages[1]->refresh()->status)->toBe(StageStatus::Completed);

    $event = $project->activityEvents()->where('type', ActivityType::StageApproved)->sole();

    expect($event->actor_type)->toBe(ActorType::Client)
        ->and($event->client_visible)->toBeTrue()
        ->and($event->data['statement'])->toBe($approval->statement);
});

test('approvals cannot be changed or removed (STG-012)', function () use ($awaiting) {
    [, , $stages] = stageProject([$awaiting, []]);
    $approval = approveAsClient($stages[0]);

    expect(fn () => $approval->update(['statement' => 'lain']))->toThrow(LogicException::class)
        ->and(fn () => $approval->delete())->toThrow(LogicException::class);
});

test('an approval on a stage that changed since the client read it is refused (F03 §6)', function () use ($awaiting) {
    [, , $stages] = stageProject([['name' => 'Gambar kerja', ...$awaiting], []]);
    $seen = $stages[0]->load('project')->approvalStatement();
    $stages[0]->update(['name' => 'Gambar kerja revisi']);

    expect(fn () => approveAsClient($stages[0], $seen))
        ->toThrow(ValidationException::class, ChangeStageStatus::STALE);

    expect(Approval::query()->count())->toBe(0);
});

test('an on-hold project cannot be approved', function () use ($awaiting) {
    [, $project, $stages] = stageProject([$awaiting, []]);
    $project->update(['status' => ProjectStatus::OnHold, 'status_reason' => 'Menunggu izin bangunan']);

    expect(fn () => approveAsClient($stages[0]))->toThrow(ValidationException::class, 'Proyek sedang ditunda');
});

test('only the project\'s own client can approve (STG-015)', function () use ($awaiting) {
    [, $project, $stages] = stageProject([$awaiting, []]);
    $stranger = Client::factory()->create(['team_id' => $project->team_id]);

    expect(fn () => app(ChangeStageStatus::class)->approve(
        $stages[0],
        $stranger,
        $stages[0]->load('project')->approvalStatement(),
        '203.0.113.7',
        null,
    ))->toThrow(AuthorizationException::class);
});

test('the client can send a gated stage back with a note (STG-013)', function () use ($awaiting) {
    [$member, $project, $stages] = stageProject([['name' => 'RAB', ...$awaiting], []]);
    $stage = $stages[0]->load('project.client');

    app(ChangeStageStatus::class)->requestRevision($stage, $stage->project->client, $stage->approvalStatement(), 'Harga keramik terlalu tinggi');

    expect($stage->refresh()->status)->toBe(StageStatus::InProgress)
        ->and($project->activityEvents()->where('type', ActivityType::StageRevisionRequested)->sole()->sentence())
        ->toEndWith('meminta revisi tahap RAB: Harga keramik terlalu tinggi');

    $this->actingAs($member)
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page->where('stages.0.revisionNote', 'Harga keramik terlalu tinggi'));
});

test('approving the last stage completes the project (AC-F02-03)', function () use ($completed, $awaiting) {
    CarbonImmutable::setTestNow('2027-06-01 03:00:00');
    [$member, $project, $stages] = stageProject([$completed, $completed, $awaiting]);

    approveAsClient($stages[2]);

    $project->refresh();

    expect($project->status)->toBe(ProjectStatus::Completed)
        ->and($project->completed_at->toDateString())->toBe('2027-06-01')
        ->and($project->progress())->toBe(['done' => 3, 'total' => 3])
        ->and($project->activityEvents()->where('type', ActivityType::ProjectCompleted)->sole()->actor_name)->toBe('Sistem');

    $this->actingAs($member)
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page->where('project.status', 'completed'));
});

test('finishing the last non-gated stage completes the project (PRJ-011)', function () use ($completed, $inProgress) {
    [$member, $project, $stages] = stageProject([$completed, $inProgress]);

    $this->actingAs($member)->post(stageRoute('stages.complete', $stages[1]))->assertSessionHasNoErrors();

    expect($project->refresh()->status)->toBe(ProjectStatus::Completed);
});

test('the stage timeline shows due dates, overdue stages and the gate (STG-005, STG-006)', function () use ($inProgress) {
    CarbonImmutable::setTestNow('2027-03-10 20:00:00');
    [$member, $project] = stageProject([
        ['name' => 'Konsep desain', 'requires_approval' => true, 'due_date' => '2027-03-10', ...$inProgress],
        ['due_date' => '2027-03-20'],
    ]);

    $this->actingAs($member)
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/show')
            ->where('stages.0.isOverdue', true)
            ->where('stages.1.isOverdue', false)
            ->where('stages.1.blockedBy', 'Konsep desain')
            ->where('can.workOnStages', true));
});

test('owners and admins edit the pending stages of a project (STG-004)', function () use ($completed) {
    [$admin, $project, $stages] = stageProject([
        ['name' => 'Survei lokasi', ...$completed],
        ['name' => 'Gambar kerja'],
        ['name' => 'RAB'],
        ['name' => 'Serah terima'],
    ], TeamRole::Admin);

    $this->actingAs($admin)->put(route('projects.stages.update', ['current_team' => $project->team->slug, 'project' => $project->id]), [
        'stages' => [
            ['id' => $stages[0]->id, 'name' => 'Survei lokasi', 'kind' => 'other'],
            ['id' => $stages[2]->id, 'name' => 'RAB lengkap', 'kind' => 'other', 'requires_approval' => true, 'due_date' => '2027-05-01'],
            ['name' => 'Desain kolam', 'kind' => 'design', 'requires_approval' => true, 'revision_allowance' => 2],
            ['id' => $stages[3]->id, 'name' => 'Serah terima', 'kind' => 'other'],
        ],
    ])->assertSessionHasNoErrors();

    $names = $project->stages()->get();

    expect($names->pluck('name')->all())->toBe(['Survei lokasi', 'RAB lengkap', 'Desain kolam', 'Serah terima'])
        ->and($names->pluck('position')->all())->toBe([1, 2, 3, 4])
        ->and($names[1]->requires_approval)->toBeTrue()
        ->and($names[1]->due_date->toDateString())->toBe('2027-05-01')
        ->and($names[2]->revision_allowance)->toBe(2)
        ->and(Stage::query()->find($stages[1]->id))->toBeNull();

    $event = $project->activityEvents()->where('type', ActivityType::StagePlanChanged)->sole();

    expect($event->client_visible)->toBeTrue()
        ->and($event->sentence())->toContain('menambah Desain kolam')
        ->toContain('menghapus Gambar kerja')
        ->toContain('mengganti nama RAB menjadi RAB lengkap')
        ->toContain('mengubah tenggat 1 tahap');
});

test('started stages cannot be removed or reordered (STG-004, STG-010)', function (Closure $rows, string $message) use ($completed, $inProgress) {
    [$owner, $project, $stages] = stageProject([
        ['name' => 'Survei lokasi', ...$completed],
        ['name' => 'Konsep desain', ...$inProgress],
        ['name' => 'RAB'],
    ], TeamRole::Owner);

    $this->actingAs($owner)
        ->put(route('projects.stages.update', ['current_team' => $project->team->slug, 'project' => $project->id]), ['stages' => $rows($stages)])
        ->assertSessionHasErrors(['stages' => $message]);

    expect($project->stages()->pluck('name')->all())->toBe(['Survei lokasi', 'Konsep desain', 'RAB']);
})->with([
    'completed stage removed' => [fn (array $stages) => [
        ['id' => $stages[1]->id, 'name' => 'Konsep desain', 'kind' => 'other'],
        ['id' => $stages[2]->id, 'name' => 'RAB', 'kind' => 'other'],
    ], 'Tahap "Survei lokasi" sudah dimulai, jadi tidak bisa dihapus.'],
    'started stages swapped' => [fn (array $stages) => [
        ['id' => $stages[1]->id, 'name' => 'Konsep desain', 'kind' => 'other'],
        ['id' => $stages[0]->id, 'name' => 'Survei lokasi', 'kind' => 'other'],
        ['id' => $stages[2]->id, 'name' => 'RAB', 'kind' => 'other'],
    ], 'Urutan tahap yang sudah dimulai tidak bisa diubah.'],
    'stage of another project' => [fn (array $stages) => [
        ['id' => $stages[0]->id, 'name' => 'Survei lokasi', 'kind' => 'other'],
        ['id' => $stages[1]->id, 'name' => 'Konsep desain', 'kind' => 'other'],
        ['id' => Stage::factory()->create()->id, 'name' => 'RAB', 'kind' => 'other'],
    ], ChangeStageStatus::STALE],
]);

test('a pending stage that already has updates for the client stays', function () {
    [$owner, $project, $stages] = stageProject([['name' => 'Survei lokasi'], ['name' => 'RAB']], TeamRole::Owner);
    StageUpdate::factory()->create(['stage_id' => $stages[1]->id]);

    $this->actingAs($owner)
        ->put(route('projects.stages.update', ['current_team' => $project->team->slug, 'project' => $project->id]), [
            'stages' => [['id' => $stages[0]->id, 'name' => 'Survei lokasi', 'kind' => 'other']],
        ])
        ->assertSessionHasErrors(['stages' => 'Tahap "RAB" sudah punya kabar untuk klien, jadi tidak bisa dihapus.']);
});

test('members cannot edit the stage plan (03)', function () {
    [$member, $project, $stages] = stageProject([[]]);

    $this->actingAs($member)
        ->get(route('projects.stages.edit', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertForbidden();

    $this->actingAs($member)
        ->put(route('projects.stages.update', ['current_team' => $project->team->slug, 'project' => $project->id]), [
            'stages' => [['id' => $stages[0]->id, 'name' => 'Baru', 'kind' => 'other']],
        ])
        ->assertForbidden();
});

test('members post a note with photos on any stage for the client (STG-016, STG-017)', function () {
    Storage::fake('local');
    [$member, $project, $stages] = stageProject([['name' => 'Survei lokasi']]);

    $this->actingAs($member)->post(stageRoute('stages.updates.store', $stages[0]), [
        'note' => 'Pengukuran lahan selesai.',
        'photos' => [UploadedFile::fake()->image('a.jpg', 1200, 900), UploadedFile::fake()->image('b.jpg')],
        'taken_at' => ['2027-01-05 09:30:00', null],
    ])->assertSessionHasNoErrors();

    $update = $stages[0]->updates()->with('photos')->sole();

    expect($update->note)->toBe('Pengukuran lahan selesai.')
        ->and($update->photos)->toHaveCount(2)
        ->and($update->photos[0]->taken_at->toIso8601String())->toBe('2027-01-05T02:30:00+00:00')
        ->and($project->activityEvents()->where('type', ActivityType::StageUpdatePosted)->sole()->sentence())
        ->toEndWith('menambahkan kabar di tahap Survei lokasi (2 foto)');

    Storage::disk('local')->assertExists($update->photos[0]->path);

    $this->actingAs($member)
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stages.0.updates.0.note', 'Pengukuran lahan selesai.')
            ->has('stages.0.updates.0.photos', 2));
});

test('a stage update needs a note or a photo and at most 10 photos', function (array $input, string $field, string $message) {
    Storage::fake('local');
    [$member, , $stages] = stageProject([[]]);

    $this->actingAs($member)
        ->post(stageRoute('stages.updates.store', $stages[0]), $input)
        ->assertSessionHasErrors([$field => $message]);

    expect(StageUpdate::query()->count())->toBe(0);
})->with([
    'empty' => [['note' => ''], 'note', 'Tulis catatan atau tambahkan foto.'],
    'too many photos' => [fn () => ['photos' => array_map(fn () => UploadedFile::fake()->image('x.jpg', 10, 10), range(1, 11))], 'photos', 'Paling banyak 10 foto dalam satu kabar.'],
]);
