<?php

use App\Enums\ActivityType;
use App\Enums\ProjectStatus;
use App\Enums\ShareTemplate;
use App\Models\Client;
use App\Models\Project;
use App\Models\Stage;
use App\Models\User;
use App\Support\ShareMessage;
use Inertia\Testing\AssertableInertia as Assert;

function sharedProject(): array
{
    $owner = User::factory()->withStudio()->create();
    $studio = $owner->currentTeam;
    $client = Client::factory()->create(['team_id' => $studio->id, 'name' => 'Hendra', 'whatsapp_number' => '+6281234567890']);
    $project = Project::factory()->forStudio($studio)->create(['client_id' => $client->id, 'code' => 'TRB-7K2M', 'title' => 'Rumah tinggal Cempaka']);

    return [$owner, $project];
}

test('the project page offers a message with the tracker link and code (AC-F10-01)', function () {
    [$owner, $project] = sharedProject();

    $this->actingAs($owner)
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(function (Assert $page) use ($project) {
            $page->where('share.number', '6281234567890')
                ->where('share.messages.0.template', 'project_created');

            $text = $page->toArray()['props']['share']['messages'][0]['text'];

            expect($text)->toContain(route('tracker.show', ['code' => 'TRB-7K2M']))
                ->toContain('TRB-7K2M')
                ->toContain($project->team->name);
        });
});

test('every template fills all its placeholders (AC-F10-02)', function (ShareTemplate $template) {
    [, $project] = sharedProject();

    $text = ShareMessage::text($template, $project, [
        'stage' => 'Gambar kerja', 'n' => 2, 'note' => 'Jendela ditambah',
        'instalment' => 'Termin 1', 'amount' => 'Rp100.000.000', 'due_date' => '20 Des 2026',
    ]);

    expect($text)->not->toMatch('/\{\w+\}/')->toContain('TRB-7K2M');
})->with(ShareTemplate::cases());

test('a long change note is cut at 200 characters', function () {
    [, $project] = sharedProject();

    $text = ShareMessage::text(ShareTemplate::VersionPublished, $project, [
        'stage' => 'Desain 3D', 'n' => 2, 'note' => str_repeat('a', 300),
    ]);

    expect($text)->toContain(str_repeat('a', 199).'…')->not->toContain(str_repeat('a', 201));
});

test('a stage waiting on the client and a finished project get their own messages (WAS-004)', function () {
    [$owner, $project] = sharedProject();
    Stage::factory()->awaitingApproval()->create(['project_id' => $project->id, 'name' => 'RAB']);
    $project->update(['status' => ProjectStatus::Completed]);

    $this->actingAs($owner)
        ->get(route('projects.show', ['current_team' => $project->team->slug, 'project' => $project->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('share.messages.0.template', 'project_created')
            ->where('share.messages.1.template', 'approval_needed')
            ->where('share.messages.2.template', 'project_completed'));
});

test('opening a share logs only the template, internally (WAS-006)', function () {
    [$owner, $project] = sharedProject();

    $this->actingAs($owner)
        ->post(route('projects.share', ['current_team' => $project->team->slug, 'project' => $project->id]), ['template' => 'approval_needed'])
        ->assertRedirect();

    $event = $project->activityEvents()->where('type', ActivityType::WhatsappShareOpened)->sole();

    expect($event->client_visible)->toBeFalse()
        ->and($event->data)->toBe(['template' => 'approval_needed'])
        ->and($event->sentence())->toContain('permintaan persetujuan');

    $this->actingAs($owner)
        ->post(route('projects.share', ['current_team' => $project->team->slug, 'project' => $project->id]), ['template' => 'nope'])
        ->assertSessionHasErrors('template');
});

test('another studio cannot log a share', function () {
    [, $project] = sharedProject();
    $outsider = User::factory()->withStudio()->create();

    $this->actingAs($outsider)
        ->post(route('projects.share', ['current_team' => $project->team->slug, 'project' => $project->id]), ['template' => 'project_created'])
        ->assertForbidden();
});
