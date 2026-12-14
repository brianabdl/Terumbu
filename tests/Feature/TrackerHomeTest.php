<?php

use App\Actions\Stages\ChangeStageStatus;
use App\Enums\ActivityType;
use App\Enums\ProjectStatus;
use App\Enums\StageStatus;
use App\Models\ActivityEvent;
use App\Models\Approval;
use App\Models\Client;
use App\Models\Project;
use App\Models\Stage;
use App\Models\Team;
use App\Models\TrackerSession;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A studio project for client Hendra with the given stages, and a device
 * cookie value holding a session for it.
 *
 * @param  array<int, array<string, mixed>>  $stages
 * @return array{0: Project, 1: string, 2: array<int, Stage>, 3: User}
 */
function clientProject(array $stages): array
{
    $owner = User::factory()->withStudio()->create(['email' => 'sri@studio.test']);
    /** @var Team $studio */
    $studio = $owner->currentTeam;
    $studio->update(['whatsapp_number' => '+6281111222333']);
    $client = Client::factory()->create(['team_id' => $studio->id, 'name' => 'Hendra', 'whatsapp_number' => '+6281234567890']);
    $project = Project::factory()->forStudio($studio)->create(['client_id' => $client->id, 'title' => 'Rumah tinggal Cempaka']);

    $created = [];

    foreach ($stages as $index => $attributes) {
        $created[] = Stage::factory()->create(['project_id' => $project->id, 'position' => $index + 1, ...$attributes]);
    }

    [, $token] = TrackerSession::start($project);

    return [$project, json_encode([$token]), $created, $owner];
}

$awaiting = ['name' => 'Gambar kerja', 'status' => StageStatus::AwaitingApproval, 'requires_approval' => true, 'started_at' => now()->subDay()];

test('the client approves a stage from the tracker (AC-F03-02)', function () use ($awaiting) {
    [$project, $cookie, $stages] = clientProject([$awaiting, []]);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14)')
        ->post(route('tracker.stages.approve', ['code' => $project->code, 'stage' => $stages[0]->id]), [
            'statement' => 'Saya menyetujui Gambar kerja untuk proyek Rumah tinggal Cempaka.',
        ])
        ->assertRedirect(route('tracker.show', ['code' => $project->code]))
        ->assertSessionHasNoErrors();

    $approval = Approval::query()->sole();

    expect($approval->user_agent)->toBe('Mozilla/5.0 (Linux; Android 14)')
        ->and($approval->ip_address)->toBe('127.0.0.1')
        ->and($approval->client_id)->toBe($project->client_id)
        ->and($stages[0]->refresh()->status)->toBe(StageStatus::Completed)
        ->and($project->activityEvents()->where('type', ActivityType::StageApproved)->count())->toBe(1);
});

test('a studio owner cannot approve on the client\'s behalf (AC-F03-03)', function () use ($awaiting) {
    [$project, , $stages, $owner] = clientProject([$awaiting]);

    $this->actingAs($owner)
        ->post(route('tracker.stages.approve', ['code' => $project->code, 'stage' => $stages[0]->id]), [
            'statement' => $stages[0]->load('project')->approvalStatement(),
        ])
        ->assertForbidden();

    expect(Approval::query()->count())->toBe(0)
        ->and($stages[0]->refresh()->status)->toBe(StageStatus::AwaitingApproval);
});

test('the client asks for a revision with a note (STG-013)', function () use ($awaiting) {
    [$project, $cookie, $stages] = clientProject([$awaiting]);
    $url = route('tracker.stages.revision', ['code' => $project->code, 'stage' => $stages[0]->id]);
    $statement = $stages[0]->load('project')->approvalStatement();

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post($url, ['statement' => $statement, 'note' => ''])
        ->assertSessionHasErrors(['note' => 'Tulis apa yang perlu diubah, supaya studio tahu yang harus diperbaiki.']);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post($url, ['statement' => $statement, 'note' => 'Tambahkan jendela di kamar belakang.'])
        ->assertSessionHasNoErrors();

    expect($stages[0]->refresh()->status)->toBe(StageStatus::InProgress);
});

test('a stale approval screen is refused', function () use ($awaiting) {
    [$project, $cookie, $stages] = clientProject([$awaiting]);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(route('tracker.stages.approve', ['code' => $project->code, 'stage' => $stages[0]->id]), [
            'statement' => 'Saya menyetujui Gambar kerja lama untuk proyek Rumah tinggal Cempaka.',
        ])
        ->assertSessionHasErrors(['stage' => ChangeStageStatus::STALE]);
});

test('a stage of another project cannot be approved through this session', function () use ($awaiting) {
    [$project, $cookie] = clientProject([$awaiting]);
    $other = Stage::factory()->awaitingApproval()->create();

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(route('tracker.stages.approve', ['code' => $project->code, 'stage' => $other->id]), ['statement' => 'x'])
        ->assertNotFound();
});

test('the tracker leads with the status line and the stage waiting on the client (TRK-008, TRK-009)', function () use ($awaiting) {
    [$project, $cookie, $stages] = clientProject([
        ['status' => StageStatus::Completed, 'completed_at' => now()],
        $awaiting,
        [],
    ]);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->get(route('tracker.show', ['code' => $project->code]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tracker/show')
            ->where('project.statusLine', 'Tahap 2 dari 3: Gambar kerja, menunggu persetujuan Anda')
            ->where('nextAction', ['type' => 'stage_approval', 'stageId' => $stages[1]->id])
            ->where('stages.1.approvalStatement', 'Saya menyetujui Gambar kerja untuk proyek Rumah tinggal Cempaka.')
            ->where('studio.chatUrl', 'https://wa.me/6281111222333?text='.rawurlencode('Halo '.$project->team->name.', saya Hendra dari proyek '.$project->code.'.')));
});

test('an on-hold project shows its banner reason and offers nothing to do (TRK-013)', function () use ($awaiting) {
    [$project, $cookie] = clientProject([$awaiting]);
    $project->update(['status' => ProjectStatus::OnHold, 'status_reason' => 'Menunggu izin bangunan']);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->get(route('tracker.show', ['code' => $project->code]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('project.status', 'on_hold')
            ->where('project.statusReason', 'Menunggu izin bangunan')
            ->where('nextAction', null));
});

test('the tracker sends nothing internal to the client (TRK-012, AC-F13-02)', function () {
    [$project, $cookie] = clientProject([[]]);
    ActivityEvent::factory()->create(['project_id' => $project->id, 'type' => ActivityType::ProjectCodeRotated, 'category' => 'proyek', 'client_visible' => false, 'data' => []]);
    $otherProject = Project::factory()->forStudio($project->team)->create(['title' => 'Proyek rahasia lain']);

    $response = $this->withCookie(TrackerSession::COOKIE, $cookie)->get(route('tracker.show', ['code' => $project->code]));

    $props = json_encode($response->viewData('page')['props']);

    expect($props)->not->toContain('mengganti kode proyek')
        ->not->toContain('membuka halaman proyek')
        ->not->toContain('6281234567890')
        ->not->toContain('sri@studio.test')
        ->not->toContain($otherProject->title)
        ->not->toContain($otherProject->code);
});

test('opening the tracker is recorded once a day and the studio sees it (TRK-015)', function () {
    [$project, $cookie, , $owner] = clientProject([[]]);

    $this->withCookie(TrackerSession::COOKIE, $cookie)->get(route('tracker.show', ['code' => $project->code]));
    $this->withCookie(TrackerSession::COOKIE, $cookie)->get(route('tracker.show', ['code' => $project->code]));

    $opened = $project->activityEvents()->where('type', ActivityType::TrackerOpened)->sole();

    expect($opened->client_visible)->toBeFalse();

    $this->actingAs($owner)
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page->whereNot('project.clientLastSeenAt', null));
});
