<?php

use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\DesignVersion;
use App\Models\Project;
use App\Models\Stage;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Valid input for the studio form (teams.store and teams.update).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function studioDetails(array $overrides = []): array
{
    return [
        'name' => 'Studio Ruang Lapang',
        'category' => 'architecture',
        'city' => 'Malang',
        'whatsapp_number' => '0812 0000 0001',
        ...$overrides,
    ];
}

/*
|--------------------------------------------------------------------------
| Terumbu fixtures shared by several feature tests
|--------------------------------------------------------------------------
*/

/**
 * A Rp500.000.000 project starting on 4 Jan 2027 with three stages, and an
 * owner, an admin and a member of its studio.
 *
 * @return array{0: Project, 1: array<int, Stage>, 2: array<string, User>}
 */
function planProject(string $start = '2027-01-04'): array
{
    $owner = User::factory()->withStudio()->create();
    /** @var Team $studio */
    $studio = $owner->currentTeam;
    $users = ['owner' => $owner];

    foreach ([TeamRole::Admin, TeamRole::Member] as $role) {
        $users[$role->value] = User::factory()->create();
        $studio->members()->attach($users[$role->value], ['role' => $role->value]);
    }

    $client = Client::factory()->create(['team_id' => $studio->id, 'name' => 'Hendra']);
    $project = Project::factory()->forStudio($studio)->create([
        'client_id' => $client->id,
        'value' => 500_000_000,
        'start_date' => $start,
        'target_date' => '2027-12-31',
        'title' => 'Rumah tinggal Cempaka',
    ]);
    $stages = collect(['Desain 3D', 'Pekerjaan struktur', 'Serah terima'])->map(fn (string $name, int $index) => Stage::factory()->create([
        'project_id' => $project->id,
        'position' => $index + 1,
        'name' => $name,
        'kind' => $index === 0 ? StageKind::Design : StageKind::Other,
        'requires_approval' => $index !== 1 ? true : false,
        'status' => StageStatus::Pending,
    ]))->all();

    return [$project, $stages, $users];
}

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
