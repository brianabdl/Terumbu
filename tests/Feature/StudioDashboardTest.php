<?php

use App\Enums\ProjectStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\DesignVersion;
use App\Models\Instalment;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\Stage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function dashboardUrl(Project $project, array $query = []): string
{
    return route('dashboard', ['current_team' => $project->team->slug, ...$query]);
}

/**
 * Project A with a new client pin and project B, in the same studio, with
 * an overdue instalment.
 *
 * @return array{0: Project, 1: Project, 2: array<string, User>, 3: RevisionPin}
 */
function busyStudio(): array
{
    CarbonImmutable::setTestNow('2027-03-01 03:00:00');
    [$projectA, $stagesA, $users] = planProject('2027-01-04');
    $design = $stagesA[0];
    $design->update(['status' => StageStatus::InProgress]);
    $version = DesignVersion::factory()->inReview()->create(['stage_id' => $design->id]);
    $pin = RevisionPin::factory()->create(['design_version_id' => $version->id, 'number' => 4]);

    $projectB = Project::factory()->forStudio($projectA->team)->create(['title' => 'Renovasi dapur', 'start_date' => '2027-01-04', 'target_date' => '2027-02-01']);
    Instalment::factory()->create(['project_id' => $projectB->id, 'label' => 'Uang muka', 'amount' => 30_000_000, 'due_recorded_at' => now()]);

    return [$projectA, $projectB, $users, $pin];
}

test('new pins and overdue instalments need action and link to them (AC-F11-01)', function () {
    [$projectA, $projectB, $users] = busyStudio();

    $this->actingAs($users['owner'])
        ->get(dashboardUrl($projectA))
        ->assertInertia(function (Assert $page) use ($projectA, $projectB) {
            $items = collect($page->toArray()['props']['dashboard']['needsAction']);
            $pin = $items->firstWhere('type', 'pin');
            $instalment = $items->firstWhere('type', 'instalment_overdue');

            expect($pin['projectId'])->toBe($projectA->id)
                ->and($pin['issue'])->toBe('pin #4')
                ->and($pin['stageId'])->not->toBeNull()
                ->and($instalment['projectId'])->toBe($projectB->id)
                ->and($instalment['issue'])->toBe('Uang muka, Rp30.000.000')
                ->and($items->pluck('type')->search('pin'))->toBeLessThan($items->pluck('type')->search('instalment_overdue'));
        });
});

test('a pin stops being new once a team member opens it (F11 §4)', function () {
    [$projectA, , $users, $pin] = busyStudio();

    $this->actingAs($users['member'])->get(route('stages.design', ['current_team' => $projectA->team->slug, 'project' => $projectA->id, 'stage' => $pin->stage_id]));

    $this->actingAs($users['owner'])
        ->get(dashboardUrl($projectA))
        ->assertInertia(fn (Assert $page) => expect(collect($page->toArray()['props']['dashboard']['needsAction'])->where('type', 'pin'))->toHaveCount(0));
});

test('each count equals its filtered list (AC-F11-02)', function () {
    [$projectA, , $users] = busyStudio();

    $response = $this->actingAs($users['owner'])->get(dashboardUrl($projectA));
    $counts = $response->viewData('page')['props']['dashboard']['counts'];

    foreach (['active' => 'active', 'late' => 'late', 'openPinProjects' => 'open_pins', 'unpaidProjects' => 'unpaid', 'designReview' => 'design_review'] as $count => $filter) {
        $this->actingAs($users['owner'])
            ->get(route('projects.index', ['current_team' => $projectA->team->slug, 'status' => $filter]))
            ->assertInertia(fn (Assert $page) => $page->where('projects.total', $counts[$count]));
    }

    expect($counts['active'])->toBe(2)
        ->and($counts['late'])->toBe(1)
        ->and($counts['openPins'])->toBe(1)
        ->and($counts['unpaid'])->toBe(1)
        ->and($counts['roundsAllowed'])->toBe(0);
});

test('members see no money totals and owners do (DSH-007)', function () {
    [$projectA, , $users] = busyStudio();

    $this->actingAs($users['member'])->get(dashboardUrl($projectA))->assertInertia(fn (Assert $page) => $page->where('dashboard.money', null));
    $this->actingAs($users['owner'])->get(dashboardUrl($projectA))->assertInertia(fn (Assert $page) => $page->where('dashboard.money.overdue', 30_000_000));
});

test('nothing from another studio appears (AC-F11-03)', function () {
    [$projectA] = busyStudio();
    $other = User::factory()->withStudio()->create();
    $mine = Project::factory()->forStudio($other->currentTeam)->create(['title' => 'Proyek sendiri']);

    $response = $this->actingAs($other)->get(route('dashboard', ['current_team' => $other->currentTeam->slug]));
    $props = json_encode($response->viewData('page')['props']['dashboard']);

    expect($props)->not->toContain($projectA->title)->not->toContain('Renovasi dapur')->toContain($mine->title);
});

test('more than 10 items show 10 and the total, a quiet construction stage needs action (DSH-001)', function () {
    CarbonImmutable::setTestNow('2027-03-01 03:00:00');
    [$project, , $users] = planProject('2027-01-04');
    Stage::factory()->create(['project_id' => $project->id, 'position' => 8, 'kind' => StageKind::Construction, 'status' => StageStatus::InProgress, 'started_at' => '2027-02-01']);

    foreach (range(1, 12) as $number) {
        Stage::factory()->create(['project_id' => $project->id, 'position' => 9 + $number, 'due_date' => '2027-02-0'.min(9, $number)]);
    }

    $this->actingAs($users['owner'])
        ->get(dashboardUrl($project))
        ->assertInertia(fn (Assert $page) => $page->has('dashboard.needsAction', 10)->where('dashboard.needsActionTotal', 13));

    $this->actingAs($users['owner'])
        ->get(dashboardUrl($project, ['semua' => 1]))
        ->assertInertia(function (Assert $page) {
            expect(collect($page->toArray()['props']['dashboard']['needsAction'])->pluck('type'))->toContain('site_quiet');
        });
});

test('an empty studio sees the empty state', function () {
    $owner = User::factory()->withStudio()->create();

    $this->actingAs($owner)
        ->get(route('dashboard', ['current_team' => $owner->currentTeam->slug]))
        ->assertInertia(fn (Assert $page) => $page->where('dashboard.hasProjects', false));
});

test('the dashboard runs a fixed number of queries however many projects (NFR-PERF-006)', function () {
    [$projectA, , $users] = busyStudio();
    $count = function () use ($projectA, $users) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($users['owner'])->get(dashboardUrl($projectA));

        return count(DB::getQueryLog());
    };

    $before = $count();
    Project::factory()->count(5)->forStudio($projectA->team)->create(['status' => ProjectStatus::Active])
        ->each(fn (Project $project) => Stage::factory()->count(3)->create(['project_id' => $project->id]));

    expect($count())->toBe($before);
});
