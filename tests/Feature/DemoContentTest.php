<?php

use App\Enums\DesignVersionStatus;
use App\Enums\InstalmentStatus;
use App\Enums\ProjectStatus;
use App\Models\DesignVersion;
use App\Models\Instalment;
use App\Models\Payment;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\Team;
use App\Models\TrackerSession;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    config(['terumbu.demo' => true]);
});

test('a fresh seed has a project in every state, and each opens on both sides (AC-F15-01)', function () {
    $this->seed(DemoSeeder::class);

    $studio = Team::query()->where('name', DemoSeeder::STUDIO)->sole();
    $owner = User::query()->where('email', 'sri@ruanglapang.test')->sole();
    $project = fn (string $code) => Project::query()->where('code', $code)->sole();

    expect($project('TRB-DM2A')->activityEvents()->count())->toBe(1)
        ->and($project('TRB-DM2B')->stages()->where('position', 3)->sole()->designVersions()->whereNotNull('number')->get()
            ->map(fn (DesignVersion $version) => md5(Storage::disk('local')->get($version->model_path)))->unique()->count())->toBe(2)
        ->and(RevisionPin::query()->whereIn('stage_id', $project('TRB-DM2B')->stages()->pluck('id'))->pluck('status')->map->value->unique()->sort()->values()->all())
        ->toContain('open', 'in_progress', 'done', 'declined')
        ->and(RevisionPin::query()->where('additional_work_outcome', 'pending')->whereIn('stage_id', $project('TRB-DM2C')->stages()->pluck('id'))->count())->toBe(1)
        ->and($project('TRB-DM2D')->instalments->map(fn (Instalment $instalment) => $instalment->status())->all())
        ->toContain(InstalmentStatus::Paid, InstalmentStatus::Due, InstalmentStatus::Overdue)
        ->and(Payment::query()->whereNotNull('voided_at')->count())->toBe(1)
        ->and($project('TRB-DM2D')->costItems()->whereNotNull('actual_amount')->count())->toBeGreaterThan(0)
        ->and($project('TRB-DM2E')->isLate())->toBeTrue()
        ->and($project('TRB-DM2F')->status)->toBe(ProjectStatus::OnHold)
        ->and($project('TRB-DM2G')->status)->toBe(ProjectStatus::Completed)
        ->and($project('TRB-DM2H')->status)->toBe(ProjectStatus::Cancelled)
        ->and($studio->projects()->where('status', ProjectStatus::Completed)->count())->toBeGreaterThanOrEqual(3)
        ->and($studio->is_demo)->toBeTrue()
        ->and($studio->profile_published_at)->not->toBeNull()
        ->and(DesignVersion::query()->where('status', DesignVersionStatus::InReview)->count())->toBeGreaterThan(0);

    foreach (['TRB-DM2A', 'TRB-DM2B', 'TRB-DM2C', 'TRB-DM2D', 'TRB-DM2E', 'TRB-DM2F', 'TRB-DM2G', 'TRB-DM2H'] as $code) {
        $this->actingAs($owner)->get(route('projects.show', ['current_team' => $studio->slug, 'project' => $project($code)->id]))->assertOk();
        [, $token] = TrackerSession::start($project($code));
        $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))->get(route('tracker.show', ['code' => $code]))->assertOk();
    }

    $this->actingAs($owner)->get(route('dashboard', ['current_team' => $studio->slug]))->assertOk();
    $this->get(route('studio.profile', $studio->slug))->assertOk();
});

test('the demo codes and logins are the same on every seed, and reset leaves other studios alone (AC-F15-02, DEM-008)', function () {
    $this->seed(DemoSeeder::class);
    $first = Project::query()->orderBy('code')->pluck('code')->all();
    $other = User::factory()->withStudio()->create();
    $kept = Project::factory()->forStudio($other->currentTeam)->create();

    $this->artisan('demo:reset', ['--force' => true])->assertSuccessful();

    expect(Project::query()->whereKeyNot($kept->id)->orderBy('code')->pluck('code')->all())->toBe($first)
        ->and(Project::query()->whereKey($kept->id)->exists())->toBeTrue()
        ->and(User::query()->where('email', 'sri@ruanglapang.test')->count())->toBe(1)
        ->and(auth()->attempt(['email' => 'sri@ruanglapang.test', 'password' => config('terumbu.demo_password')]))->toBeTrue();
});

test('reset refuses outside demo mode', function () {
    config(['terumbu.demo' => false]);

    $this->artisan('demo:reset', ['--force' => true])->assertFailed();
});

test('demo accounts cannot change their password, email or delete the studio (AC-F15-03)', function () {
    $this->seed(DemoSeeder::class);
    $owner = User::query()->where('email', 'sri@ruanglapang.test')->sole();
    $studio = Team::query()->where('name', DemoSeeder::STUDIO)->sole();

    $this->actingAs($owner)
        ->put(route('user-password.update'), ['current_password' => config('terumbu.demo_password'), 'password' => 'Baru-Sekali-123!', 'password_confirmation' => 'Baru-Sekali-123!'])
        ->assertSessionHasErrors(['password' => 'Akun demo tidak bisa diubah.']);
    $this->actingAs($owner)
        ->patch(route('profile.update'), ['name' => $owner->name, 'email' => 'lain@contoh.test'])
        ->assertSessionHasErrors(['email' => 'Akun demo tidak bisa diubah.']);
    $this->actingAs($owner)
        ->delete(route('teams.destroy', $studio->slug), ['name' => $studio->name])
        ->assertSessionHasErrors(['name' => 'Akun demo tidak bisa diubah.']);
});
