<?php

use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\DesignVersionStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Enums\TeamRole;
use App\Models\Approval;
use App\Models\Client;
use App\Models\DesignVersion;
use App\Models\Project;
use App\Models\Stage;
use App\Models\Team;
use App\Models\TrackerSession;
use App\Models\User;
use App\Rules\ValidGlb;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('local'));

/**
 * A member of a studio with a project whose design stage is in progress.
 *
 * @return array{0: User, 1: Project, 2: Stage}
 */
function designStage(StageStatus $status = StageStatus::InProgress): array
{
    $owner = User::factory()->withStudio()->create();
    /** @var Team $studio */
    $studio = $owner->currentTeam;
    $member = User::factory()->create();
    $studio->members()->attach($member, ['role' => TeamRole::Member->value]);
    $client = Client::factory()->create(['team_id' => $studio->id]);
    $project = Project::factory()->forStudio($studio)->create(['client_id' => $client->id, 'title' => 'Rumah tinggal Cempaka']);
    $stage = Stage::factory()->create([
        'project_id' => $project->id,
        'name' => 'Desain 3D',
        'kind' => StageKind::Design,
        'requires_approval' => true,
        'revision_allowance' => 3,
        'status' => $status,
    ]);

    return [$member, $project, $stage];
}

function fakeGlb(string $name = 'rumah.glb'): UploadedFile
{
    $json = str_pad('{"asset":{"version":"2.0"}}', 28);
    $chunk = pack('V', strlen($json)).'JSON'.$json;
    $body = 'glTF'.pack('V', 2).pack('V', 12 + strlen($chunk)).$chunk;

    return UploadedFile::fake()->createWithContent($name, $body);
}

function designRoute(string $name, Stage $stage, array $extra = []): string
{
    return route($name, ['current_team' => $stage->project->team->slug, 'project' => $stage->project_id, 'stage' => $stage->id, ...$extra]);
}

test('a member uploads a GLB as a draft the client cannot see (DRV-001, DRV-003)', function () {
    [$member, $project, $stage] = designStage();

    $this->actingAs($member)
        ->post(designRoute('stages.versions.store', $stage), ['kind' => 'model', 'model' => fakeGlb()])
        ->assertSessionHasNoErrors();

    $version = $stage->designVersions()->sole();

    expect($version->status)->toBe(DesignVersionStatus::Draft)
        ->and($version->number)->toBeNull()
        ->and($project->activityEvents()->where('type', ActivityType::VersionDraftUploaded)->sole()->client_visible)->toBeFalse();

    Storage::disk('local')->assertExists($version->model_path);
});

test('a file that is not a GLB is refused whatever its name (D-012)', function () {
    [$member, , $stage] = designStage();

    $this->actingAs($member)
        ->post(designRoute('stages.versions.store', $stage), [
            'kind' => 'model',
            'model' => UploadedFile::fake()->createWithContent('rumah.glb', 'not a model at all'),
        ])
        ->assertSessionHasErrors(['model' => ValidGlb::MESSAGE]);

    expect(DesignVersion::query()->count())->toBe(0);
});

test('an image set becomes a version with its first image as poster', function () {
    [$member, , $stage] = designStage();

    $this->actingAs($member)
        ->post(designRoute('stages.versions.store', $stage), [
            'kind' => 'images',
            'images' => [UploadedFile::fake()->image('denah.png', 800, 600), UploadedFile::fake()->image('tampak.jpg')],
        ])
        ->assertSessionHasNoErrors();

    $version = $stage->designVersions()->with('images')->sole();

    expect($version->images)->toHaveCount(2)
        ->and($version->poster_path)->toBe($version->images[0]->thumbnail_path);
});

test('publishing numbers the version, supersedes the last one and waits for the client (AC-F04-02)', function () {
    [$member, $project, $stage] = designStage();
    $v1 = DesignVersion::factory()->create(['stage_id' => $stage->id]);

    $this->actingAs($member)->post(designRoute('stages.versions.publish', $stage, ['designVersion' => $v1->id]))->assertSessionHasNoErrors();

    $v2 = DesignVersion::factory()->create(['stage_id' => $stage->id]);

    $this->actingAs($member)
        ->post(designRoute('stages.versions.publish', $stage, ['designVersion' => $v2->id]), ['change_note' => ''])
        ->assertSessionHasErrors(['change_note' => 'Tulis singkat apa yang berubah di versi ini.']);

    $this->actingAs($member)
        ->post(designRoute('stages.versions.publish', $stage, ['designVersion' => $v2->id]), ['change_note' => 'Atap dibuat lebih landai.'])
        ->assertSessionHasNoErrors();

    expect($v1->refresh()->status)->toBe(DesignVersionStatus::Superseded)
        ->and($v1->number)->toBe(1)
        ->and($v2->refresh()->status)->toBe(DesignVersionStatus::InReview)
        ->and($v2->number)->toBe(2)
        ->and($stage->refresh()->status)->toBe(StageStatus::AwaitingApproval)
        ->and($project->activityEvents()->where('type', ActivityType::VersionPublished)->latest('id')->first()->sentence())
        ->toEndWith('mengirim Desain 3D versi 2 untuk ditinjau (Perbaikan dari studio): Atap dibuat lebih landai.');
});

test('a stage that has not started cannot receive a version', function () {
    [$member, , $stage] = designStage(StageStatus::Pending);
    $draft = DesignVersion::factory()->create(['stage_id' => $stage->id]);

    $this->actingAs($member)
        ->post(designRoute('stages.versions.publish', $stage, ['designVersion' => $draft->id]))
        ->assertSessionHasErrors(['change_note' => 'Mulai tahap ini dulu sebelum mengirim desain ke klien.']);
});

test('drafts can be deleted, published versions cannot (DRV-003)', function () {
    [$member, , $stage] = designStage();
    $draft = DesignVersion::factory()->create(['stage_id' => $stage->id]);
    $published = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);

    $this->actingAs($member)->delete(designRoute('stages.versions.destroy', $stage, ['designVersion' => $draft->id]))->assertSessionHasNoErrors();
    $this->actingAs($member)->delete(designRoute('stages.versions.destroy', $stage, ['designVersion' => $published->id]))->assertSessionHasErrors('version');

    expect(DesignVersion::query()->pluck('id')->all())->toBe([$published->id]);
});

test('the client sees published versions only and is led to the one in review', function () {
    [, $project, $stage] = designStage(StageStatus::AwaitingApproval);
    $inReview = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    DesignVersion::factory()->create(['stage_id' => $stage->id]);
    [, $token] = TrackerSession::start($project);

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.design', ['code' => $project->code, 'stage' => $stage->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tracker/design')
            ->has('versions', 1)
            ->where('versions.0.id', $inReview->id)
            ->where('approvalStatement', 'Saya menyetujui Desain 3D versi 1 untuk proyek Rumah tinggal Cempaka.'));

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.show', ['code' => $project->code]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('nextAction.type', 'design_review')
            ->where('nextAction.title', 'Desain 3D versi 1 siap ditinjau'));
});

test('approving a design stage records the version (STG-012)', function () {
    [, $project, $stage] = designStage(StageStatus::AwaitingApproval);
    $version = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    $stage->load('project.client');

    app(ChangeStageStatus::class)->approve($stage, $stage->project->client, $stage->approvalStatement(), '203.0.113.7', null);

    expect(Approval::query()->sole()->design_version_id)->toBe($version->id)
        ->and($version->refresh()->status)->toBe(DesignVersionStatus::Approved)
        ->and($stage->refresh()->status)->toBe(StageStatus::Completed)
        ->and($project->activityEvents()->where('type', ActivityType::StageApproved)->sole()->sentence())->toContain('menyetujui Desain 3D versi 1');
});

test('only design stages have a design page', function () {
    [$member, $project] = designStage();
    $other = Stage::factory()->create(['project_id' => $project->id, 'kind' => StageKind::Other]);

    $this->actingAs($member)->get(designRoute('stages.design', $other))->assertNotFound();
});
