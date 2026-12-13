<?php

use App\Enums\StageKind;
use App\Enums\TeamRole;
use App\Models\StageTemplate;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function templateInput(array $overrides = []): array
{
    return [
        'name' => 'Renovasi dapur',
        'stages' => [
            ['name' => 'Survei lokasi', 'kind' => 'other', 'requires_approval' => false],
            ['name' => 'Desain dapur', 'kind' => 'design', 'requires_approval' => true, 'revision_allowance' => 2],
            ['name' => 'Pemasangan', 'kind' => 'construction', 'requires_approval' => true],
        ],
        ...$overrides,
    ];
}

function studioWithMember(TeamRole $role): array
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

test('a new studio starts with the Rumah tinggal template (STG-001, AC-F01-01)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('teams.store'), studioDetails());

    $template = Team::where('name', 'Studio Ruang Lapang')->firstOrFail()->stageTemplates()->with('stages')->sole();

    expect($template->name)->toBe('Rumah tinggal')
        ->and($template->stages->pluck('name')->all())->toBe([
            'Survei lokasi', 'Konsep desain', 'Desain 3D', 'Gambar kerja',
            'RAB', 'Pekerjaan struktur', 'Pekerjaan arsitektur', 'Serah terima',
        ])
        ->and($template->stages[0]->requires_approval)->toBeFalse()
        ->and($template->stages[2]->kind)->toBe(StageKind::Design)
        ->and($template->stages[2]->revision_allowance)->toBe(3)
        ->and($template->stages[5]->kind)->toBe(StageKind::Construction);
});

test('the personal team gets no template', function () {
    $user = User::factory()->create();

    expect($user->personalTeam()->stageTemplates()->count())->toBe(0);
});

test('an admin creates a template with ordered stages (STG-002)', function () {
    [$admin, $studio] = studioWithMember(TeamRole::Admin);

    $this->actingAs($admin)
        ->post(route('templates.store', ['current_team' => $studio->slug]), templateInput())
        ->assertRedirect(route('templates.index', ['current_team' => $studio->slug]));

    $template = $studio->stageTemplates()->where('name', 'Renovasi dapur')->sole();

    expect($template->stages->map(fn ($stage) => [$stage->position, $stage->name, $stage->revision_allowance])->all())
        ->toBe([[1, 'Survei lokasi', null], [2, 'Desain dapur', 2], [3, 'Pemasangan', null]]);
});

test('saving replaces the stages in their new order', function () {
    [$owner, $studio] = studioWithMember(TeamRole::Owner);
    $template = $studio->stageTemplates()->sole();

    $this->actingAs($owner)
        ->put(route('templates.update', ['current_team' => $studio->slug, 'stageTemplate' => $template->id]), templateInput([
            'name' => 'Rumah tinggal ringkas',
            'stages' => [
                ['name' => 'Desain', 'kind' => 'design', 'requires_approval' => true, 'revision_allowance' => 1],
                ['name' => 'Bangun', 'kind' => 'construction', 'requires_approval' => true],
            ],
        ]))
        ->assertSessionHasNoErrors();

    $template->refresh();

    expect($template->name)->toBe('Rumah tinggal ringkas')
        ->and($template->stages->pluck('name')->all())->toBe(['Desain', 'Bangun']);
});

test('members can read templates but not change them (03)', function () {
    [$member, $studio] = studioWithMember(TeamRole::Member);
    $template = $studio->stageTemplates()->sole();

    $this->actingAs($member)
        ->get(route('templates.index', ['current_team' => $studio->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('templates/index')->where('canManage', false));

    $this->actingAs($member)
        ->post(route('templates.store', ['current_team' => $studio->slug]), templateInput())
        ->assertForbidden();

    $this->actingAs($member)
        ->put(route('templates.update', ['current_team' => $studio->slug, 'stageTemplate' => $template->id]), templateInput())
        ->assertForbidden();

    $this->actingAs($member)
        ->post(route('templates.archive', ['current_team' => $studio->slug, 'stageTemplate' => $template->id]))
        ->assertForbidden();
});

test('a template of another studio is not reachable (invariant 5)', function () {
    [$owner, $studio] = studioWithMember(TeamRole::Owner);
    [, $otherStudio] = studioWithMember(TeamRole::Owner);
    $foreign = $otherStudio->stageTemplates()->sole();

    $this->actingAs($owner)
        ->get(route('templates.edit', ['current_team' => $studio->slug, 'stageTemplate' => $foreign->id]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->get(route('templates.edit', ['current_team' => $otherStudio->slug, 'stageTemplate' => $foreign->id]))
        ->assertForbidden();
});

test('rejects invalid templates with clear messages', function (array $input, string $field, string $message) {
    [$owner, $studio] = studioWithMember(TeamRole::Owner);

    $this->actingAs($owner)
        ->post(route('templates.store', ['current_team' => $studio->slug]), templateInput($input))
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'no stages' => [['stages' => []], 'stages', 'Tambahkan minimal satu tahap.'],
    'unnamed stage' => [['stages' => [['name' => '', 'kind' => 'other']]], 'stages.0.name', 'Nama tahap wajib diisi.'],
    'design without allowance' => [['stages' => [['name' => 'Desain', 'kind' => 'design']]], 'stages.0.revision_allowance', 'Isi jatah revisi untuk tahap desain (0 sampai 10).'],
    'allowance above ten' => [['stages' => [['name' => 'Desain', 'kind' => 'design', 'revision_allowance' => 11]]], 'stages.0.revision_allowance', 'Jatah revisi maksimal 10.'],
]);

test('duplicating copies the stages under a new name', function () {
    [$owner, $studio] = studioWithMember(TeamRole::Owner);
    $template = $studio->stageTemplates()->sole();

    $this->actingAs($owner)
        ->post(route('templates.duplicate', ['current_team' => $studio->slug, 'stageTemplate' => $template->id]));

    $copy = $studio->stageTemplates()->where('name', 'Salinan Rumah tinggal')->sole();

    expect($copy->stages->pluck('name')->all())->toBe($template->stages->pluck('name')->all());
});

test('archiving hides a template but keeps one to choose from', function () {
    [$owner, $studio] = studioWithMember(TeamRole::Owner);
    $default = $studio->stageTemplates()->sole();
    $route = fn (StageTemplate $template) => route('templates.archive', ['current_team' => $studio->slug, 'stageTemplate' => $template->id]);

    $this->actingAs($owner)->post($route($default))
        ->assertSessionHasErrors(['template' => 'Simpan minimal satu template aktif supaya proyek baru bisa dibuat.']);

    $second = StageTemplate::factory()->create(['team_id' => $studio->id]);

    $this->actingAs($owner)->post($route($default))->assertSessionHasNoErrors();

    expect($studio->stageTemplates()->active()->pluck('id')->all())->toBe([$second->id]);

    $this->actingAs($owner)
        ->delete(route('templates.restore', ['current_team' => $studio->slug, 'stageTemplate' => $default->id]));

    expect($default->fresh()->isArchived())->toBeFalse();
});
