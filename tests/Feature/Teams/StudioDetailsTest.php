<?php

use App\Enums\StudioCategory;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('a new user creates their first studio and lands on its dashboard (AC-F01-01)', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('teams.store'), studioDetails([
        'whatsapp_number' => '0812-3456-7890',
    ]));

    $studio = Team::where('name', 'Studio Ruang Lapang')->firstOrFail();

    $response->assertRedirect(route('dashboard', ['current_team' => $studio->slug]));

    expect($studio->is_personal)->toBeFalse()
        ->and($studio->category)->toBe(StudioCategory::Architecture)
        ->and($studio->city)->toBe('Malang')
        ->and($studio->whatsapp_number)->toBe('+6281234567890')
        ->and($user->fresh()->teamRole($studio))->toBe(TeamRole::Owner)
        ->and($user->fresh()->current_team_id)->toBe($studio->id);
});

test('the create studio page lists invitations waiting for the user', function () {
    $user = User::factory()->create(['email' => 'dimas@example.com']);
    $studio = Team::factory()->create(['name' => 'Studio Ruang Lapang']);
    $owner = User::factory()->create();
    $studio->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    TeamInvitation::factory()->create([
        'team_id' => $studio->id,
        'email' => 'dimas@example.com',
        'invited_by' => $owner->id,
    ]);

    $this->actingAs($user)
        ->get(route('teams.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teams/create')
            ->where('isFirstStudio', true)
            ->has('categories', 4)
            ->where('pendingInvitations.0.team.name', 'Studio Ruang Lapang'),
        );
});

test('rejects studio details that are missing or invalid', function (array $input, string $field, string $message) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('teams.store'), studioDetails($input))
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'missing name' => [['name' => ''], 'name', 'Nama studio wajib diisi.'],
    'unknown category' => [['category' => 'bakery'], 'category', 'Pilihan kategori tidak valid.'],
    'missing city' => [['city' => ''], 'city', 'Kota wajib diisi.'],
    'landline number' => [['whatsapp_number' => '0341 123456'], 'whatsapp_number', 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.'],
]);

test('stores an uploaded logo privately and shows it through a signed link', function () {
    Storage::fake('local');
    $user = User::factory()->withStudio()->create();
    $studio = $user->currentTeam;

    $this->actingAs($user)
        ->patch(route('teams.update', $studio), studioDetails([
            'name' => $studio->name,
            'logo' => UploadedFile::fake()->image('logo.png', 600, 600),
        ]))
        ->assertSessionHasNoErrors();

    $studio->refresh();

    Storage::disk('local')->assertExists($studio->logo_path);
    expect($studio->logoUrl())->toContain('/files/')->toContain('signature=');
});

test('removes the logo when asked', function () {
    Storage::fake('local');
    $user = User::factory()->withStudio(['logo_path' => 'studios/logos/old.webp'])->create();
    $studio = $user->currentTeam;

    $this->actingAs($user)
        ->patch(route('teams.update', $studio), studioDetails([
            'name' => $studio->name,
            'remove_logo' => true,
        ]))
        ->assertSessionHasNoErrors();

    expect($studio->fresh()->logo_path)->toBeNull();
});

test('rejects a logo larger than 2 MB', function () {
    $user = User::factory()->withStudio()->create();

    $this->actingAs($user)
        ->patch(route('teams.update', $user->currentTeam), studioDetails([
            'logo' => UploadedFile::fake()->image('logo.png')->size(2049),
        ]))
        ->assertSessionHasErrors(['logo' => 'Ukuran logo maksimal 2 MB.']);
});

test('members cannot edit studio details (AC-F01-02)', function () {
    $owner = User::factory()->withStudio(['name' => 'Studio Ruang Lapang'])->create();
    $studio = $owner->currentTeam;
    $member = User::factory()->create();
    $studio->members()->attach($member, ['role' => TeamRole::Member->value]);

    $this->actingAs($member)
        ->patch(route('teams.update', $studio), studioDetails(['name' => 'Diganti']))
        ->assertForbidden();

    expect($studio->fresh()->name)->toBe('Studio Ruang Lapang');
});

test('the personal team has no settings pages (D-020)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('teams.edit', $user->personalTeam()))
        ->assertNotFound();
});

test('shared props never expose the personal team as the current studio', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('teams.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentTeam', null)
            ->where('teams', []),
        );
});
