<?php

use App\Actions\Payments\MarkInstalmentsDue;
use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\InstalmentKind;
use App\Enums\InstalmentStatus;
use App\Enums\ProjectStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Enums\TeamRole;
use App\Models\Client;
use App\Models\DesignVersion;
use App\Models\Instalment;
use App\Models\Project;
use App\Models\Stage;
use App\Models\Team;
use App\Models\TrackerSession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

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

function planUrl(Project $project): string
{
    return route('projects.payment-plan.update', ['current_team' => $project->team->slug, 'project' => $project->id]);
}

/**
 * @return array<int, array<string, mixed>>
 */
function balancedPlan(Stage $first, Stage $second): array
{
    return [
        ['label' => 'Uang muka', 'amount' => 150_000_000, 'stage_id' => null, 'term_days' => 7],
        ['label' => 'Desain disetujui', 'amount' => 100_000_000, 'stage_id' => $first->id, 'term_days' => 7],
        ['label' => 'Struktur selesai', 'amount' => 150_000_000, 'stage_id' => $second->id, 'term_days' => 14],
        ['label' => 'Serah terima', 'amount' => 100_000_000, 'stage_id' => null, 'term_days' => 7],
    ];
}

test('a plan must add up to the project value (AC-F06-01)', function () {
    [$project, , $users] = planProject();

    $this->actingAs($users['admin'])
        ->put(planUrl($project), ['instalments' => [
            ['label' => 'Uang muka', 'amount' => 245_000_000, 'term_days' => 7],
            ['label' => 'Pelunasan', 'amount' => 250_000_000, 'term_days' => 7],
        ]])
        ->assertSessionHasErrors(['instalments' => 'Kurang Rp5.000.000 dari nilai proyek.']);

    $this->actingAs($users['admin'])
        ->put(planUrl($project), ['instalments' => [
            ['label' => 'Uang muka', 'amount' => 505_000_000, 'term_days' => 7],
        ]])
        ->assertSessionHasErrors(['instalments' => 'Lebih Rp5.000.000 dari nilai proyek.']);

    expect($project->instalments()->count())->toBe(0);
});

test('saving a plan gates the linked stages and writes one history entry (STG-009, PAY-004)', function () {
    [$project, $stages, $users] = planProject();
    $plan = balancedPlan($stages[0], $stages[1]);

    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => $plan])->assertSessionHasNoErrors();

    expect($project->instalments()->pluck('label')->all())->toBe(['Uang muka', 'Desain disetujui', 'Struktur selesai', 'Serah terima'])
        ->and($stages[1]->refresh()->requires_approval)->toBeTrue()
        ->and($project->activityEvents()->where('type', ActivityType::PaymentPlanChanged)->sole()->sentence())
        ->toContain('menambah Uang muka, Desain disetujui, Struktur selesai, Serah terima');

    $plan[2]['stage_id'] = $stages[0]->id;
    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => $plan])
        ->assertSessionHasErrors(['instalments' => 'Satu tahap hanya bisa memicu satu termin.']);
});

test('a linked stage stays gated and cannot be removed (AC-F03-05)', function () {
    [$project, $stages, $users] = planProject();
    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => balancedPlan($stages[0], $stages[1])]);

    $this->actingAs($users['owner'])
        ->put(route('projects.stages.update', ['current_team' => $project->team->slug, 'project' => $project->id]), ['stages' => [
            ['id' => $stages[0]->id, 'name' => 'Desain 3D', 'kind' => 'design', 'requires_approval' => false, 'revision_allowance' => 3],
            ['id' => $stages[1]->id, 'name' => 'Pekerjaan struktur', 'kind' => 'other', 'requires_approval' => true],
            ['id' => $stages[2]->id, 'name' => 'Serah terima', 'kind' => 'other', 'requires_approval' => true],
        ]])
        ->assertSessionHasErrors(['stages' => 'Tahap ini terhubung ke termin pembayaran, jadi tetap perlu persetujuan klien.']);

    $this->actingAs($users['owner'])
        ->put(route('projects.stages.update', ['current_team' => $project->team->slug, 'project' => $project->id]), ['stages' => [
            ['id' => $stages[0]->id, 'name' => 'Desain 3D', 'kind' => 'design', 'requires_approval' => true, 'revision_allowance' => 3],
            ['id' => $stages[2]->id, 'name' => 'Serah terima', 'kind' => 'other', 'requires_approval' => true],
        ]])
        ->assertSessionHasErrors('stages');
});

test('approving the linked stage makes its instalment due with a due date (AC-F06-02, AC-F03-02)', function () {
    CarbonImmutable::setTestNow('2027-01-10 03:00:00');
    [$project, $stages, $users] = planProject('2027-02-01');
    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => balancedPlan($stages[0], $stages[1])]);
    $instalment = $project->instalments()->where('label', 'Desain disetujui')->sole();

    expect($instalment->refresh()->load('project', 'stage')->status())->toBe(InstalmentStatus::Scheduled);

    $stages[0]->update(['status' => StageStatus::AwaitingApproval, 'kind' => StageKind::Other]);
    $stages[0]->load('project.client');
    app(ChangeStageStatus::class)->approve($stages[0], $stages[0]->project->client, $stages[0]->approvalStatement(), '203.0.113.7', null);

    $instalment = Instalment::query()->with('project', 'stage')->find($instalment->id);

    expect($instalment->status())->toBe(InstalmentStatus::Due)
        ->and($instalment->dueDate()->toDateString())->toBe('2027-01-17')
        ->and($project->activityEvents()->where('type', ActivityType::InstalmentDue)->sole()->sentence())
        ->toBe('Termin Desain disetujui sebesar Rp100.000.000 jatuh tempo 17 Jan 2027');

    CarbonImmutable::setTestNow('2027-01-18 03:00:00');

    expect(Instalment::query()->with('project', 'stage')->find($instalment->id)->status())->toBe(InstalmentStatus::Overdue);
});

test('a project start instalment is due once the start date arrives, written once', function () {
    CarbonImmutable::setTestNow('2027-01-03 10:00:00');
    [$project, $stages, $users] = planProject('2027-01-04');
    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => balancedPlan($stages[0], $stages[1])]);

    expect($project->activityEvents()->where('type', ActivityType::InstalmentDue)->count())->toBe(0);

    CarbonImmutable::setTestNow('2027-01-04 05:00:00');

    expect(app(MarkInstalmentsDue::class)->everywhere())->toBe(2)
        ->and(app(MarkInstalmentsDue::class)->everywhere())->toBe(0)
        ->and($project->activityEvents()->where('type', ActivityType::InstalmentDue)->count())->toBe(2)
        ->and($project->activityEvents()->where('type', ActivityType::InstalmentDue)->first()->actor_name)->toBe('Sistem');
});

test('a due instalment keeps its trigger (PAY-013)', function () {
    CarbonImmutable::setTestNow('2027-01-10 03:00:00');
    [$project, $stages, $users] = planProject('2027-01-04');
    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => balancedPlan($stages[0], $stages[1])]);
    $rows = $project->instalments->map(fn (Instalment $instalment) => [
        'id' => $instalment->id, 'label' => $instalment->label, 'amount' => $instalment->amount,
        'stage_id' => $instalment->stage_id, 'term_days' => $instalment->term_days,
    ])->all();
    $rows[0]['stage_id'] = $stages[2]->id;

    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => $rows])
        ->assertSessionHasErrors(['instalments.0.stage_id' => 'Termin ini sudah jatuh tempo, jadi pemicunya tidak bisa diubah.']);
});

test('only owners and admins edit the plan (D-017)', function () {
    [$project, $stages, $users] = planProject();

    $this->actingAs($users['member'])->put(planUrl($project), ['instalments' => balancedPlan($stages[0], $stages[1])])->assertForbidden();
    $this->actingAs($users['member'])
        ->get(route('projects.payment-plan.edit', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertForbidden();
    $this->actingAs($users['admin'])
        ->get(route('projects.payment-plan.edit', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page->component('projects/payment-plan')->has('suggestion', 4));
});

test('cancelling an instalment leaves the plan to be rebalanced (PAY-014)', function () {
    [$project, $stages, $users] = planProject();
    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => balancedPlan($stages[0], $stages[1])]);
    $last = $project->instalments()->where('label', 'Serah terima')->sole();
    $url = route('instalments.cancel', ['current_team' => $project->team->slug, 'project' => $project->id, 'instalment' => $last->id]);

    $this->actingAs($users['admin'])->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($users['admin'])->post($url, ['reason' => 'Digabung ke termin lain'])->assertSessionHasNoErrors();

    expect($last->refresh()->isCancelled())->toBeTrue()
        ->and($project->activityEvents()->where('type', ActivityType::InstalmentCancelled)->sole()->sentence())->toContain('membatalkan termin Serah terima: Digabung ke termin lain');

    $this->actingAs($users['owner'])
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page->where('payments.shortfall', 100_000_000));

    $this->actingAs($users['owner'])
        ->put(planUrl($project), ['instalments' => [
            ...$project->instalments()->whereNull('cancelled_at')->get()->map(fn (Instalment $instalment) => [
                'id' => $instalment->id, 'label' => $instalment->label,
                'amount' => $instalment->label === 'Struktur selesai' ? 250_000_000 : $instalment->amount,
                'stage_id' => $instalment->stage_id, 'term_days' => $instalment->term_days,
            ])->all(),
        ]])
        ->assertSessionHasNoErrors();
});

test('the tracker leads with an overdue instalment after approvals (TRK-009)', function () {
    CarbonImmutable::setTestNow('2027-03-01 03:00:00');
    [$project, $stages] = planProject('2027-01-04');
    Instalment::factory()->create(['project_id' => $project->id, 'label' => 'Uang muka', 'amount' => 150_000_000]);
    Instalment::factory()->create(['project_id' => $project->id, 'position' => 2, 'label' => 'Struktur', 'amount' => 100_000_000, 'stage_id' => $stages[1]->id]);
    [, $token] = TrackerSession::start($project);

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.show', ['code' => $project->code]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('nextAction.type', 'instalment')
            ->where('nextAction.status', 'overdue')
            ->where('nextAction.title', 'Termin Uang muka')
            ->where('nextAction.amount', 'Rp150.000.000'));
});

test('a design review outranks an overdue instalment (AC-F09-05)', function () {
    CarbonImmutable::setTestNow('2027-03-01 03:00:00');
    [$project, $stages] = planProject('2027-01-04');
    Instalment::factory()->create(['project_id' => $project->id, 'label' => 'Uang muka']);
    $stages[0]->update(['status' => StageStatus::AwaitingApproval]);
    DesignVersion::factory()->inReview()->create(['stage_id' => $stages[0]->id]);
    [, $token] = TrackerSession::start($project);

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.show', ['code' => $project->code]))
        ->assertInertia(fn (Assert $page) => $page->where('nextAction.type', 'design_review'));
});

test('a due instalment on the project page offers a payment reminder message (WAS-004)', function () {
    CarbonImmutable::setTestNow('2027-01-10 03:00:00');
    [$project, , $users] = planProject('2027-01-04');
    Instalment::factory()->create(['project_id' => $project->id, 'label' => 'Uang muka', 'amount' => 150_000_000]);

    $this->actingAs($users['member'])
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(function (Assert $page) {
            $page->where('payments.instalments.0.status', 'due')->where('payments.dueNow', 150_000_000);
            $messages = $page->toArray()['props']['share']['messages'];
            $reminder = collect($messages)->firstWhere('template', 'payment_due');

            expect($reminder['text'])->toContain('Uang muka')->toContain('Rp150.000.000')->toContain('11 Jan 2027')->not->toMatch('/\{\w+\}/');
        });
});

test('on-hold and cancelled projects keep the plan read-only for cancelled ones', function () {
    [$project, $stages, $users] = planProject();
    $project->update(['status' => ProjectStatus::Cancelled]);

    $this->actingAs($users['owner'])->put(planUrl($project), ['instalments' => balancedPlan($stages[0], $stages[1])])->assertForbidden();
    expect(InstalmentKind::Planned->value)->toBe('planned');
});
