<?php

use App\Actions\Tracker\OpenTracker;
use App\Http\Middleware\EnsureTrackerSession;
use App\Models\Client;
use App\Models\Project;
use App\Models\Team;
use App\Models\TrackerSession;
use App\Models\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    RateLimiter::clear('tracker:ip:127.0.0.1');
});

/**
 * Project `TRB-7K2M` for a client with number +6281234567890.
 */
function trackedProject(string $code = 'TRB-7K2M', ?Client $client = null): Project
{
    $client ??= Client::factory()->create(['whatsapp_number' => '+6281234567890']);

    return Project::factory()->forStudio($client->team)->create([
        'client_id' => $client->id,
        'code' => $code,
    ]);
}

/**
 * The device cookie a successful entry set.
 *
 * @return array<int, string>
 */
function deviceTokens(TestResponse $response): array
{
    $cookie = collect($response->headers->getCookies())->firstWhere(fn ($cookie) => $cookie->getName() === TrackerSession::COOKIE);

    return json_decode(CookieValuePrefix::remove(decrypt($cookie->getValue(), false)), true);
}

test('a client opens their project with a loosely typed code and number (AC-F09-01)', function () {
    $project = trackedProject();

    $response = $this->post(route('tracker.open'), ['code' => 'trb 7k2m', 'whatsapp' => '0812-3456-7890']);

    $response->assertRedirect(route('tracker.show', ['code' => 'TRB-7K2M']));

    $session = TrackerSession::query()->sole();
    $cookie = collect($response->headers->getCookies())->firstWhere(fn ($cookie) => $cookie->getName() === TrackerSession::COOKIE);

    expect($session->project_id)->toBe($project->id)
        ->and($session->client_id)->toBe($project->client_id)
        ->and($session->expires_at->diffInDays(now()->addDays(30)))->toBeLessThan(1)
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(29)->getTimestamp());

    $this->withCookie(TrackerSession::COOKIE, json_encode(deviceTokens($response)))
        ->get(route('tracker.show', ['code' => 'TRB-7K2M']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tracker/show')
            ->where('project.code', 'TRB-7K2M')
            ->where('client.whatsapp', '+62 812-••••-7890'));
});

test('a wrong number and an unknown code fail the same way (AC-F09-02)', function (array $input) {
    trackedProject();

    $this->post(route('tracker.open'), $input)
        ->assertSessionHasErrors(['code' => OpenTracker::MISMATCH]);

    expect(TrackerSession::query()->count())->toBe(0)
        ->and(RateLimiter::attempts('tracker:ip:127.0.0.1'))->toBe(1);
})->with([
    'right code, wrong number' => [['code' => 'TRB-7K2M', 'whatsapp' => '0812-0000-0000']],
    'unknown code' => [['code' => 'TRB-9999', 'whatsapp' => '0812-3456-7890']],
    'not a code at all' => [['code' => 'halo', 'whatsapp' => '0812-3456-7890']],
]);

test('the sixth attempt in 10 minutes is refused even when right (AC-F09-03)', function () {
    trackedProject();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('tracker.open'), ['code' => 'TRB-7K2M', 'whatsapp' => '0899-0000-0000']);
    }

    $this->post(route('tracker.open'), ['code' => 'TRB-7K2M', 'whatsapp' => '0812-3456-7890'])
        ->assertSessionHasErrors(['code' => OpenTracker::TOO_MANY]);

    expect(TrackerSession::query()->count())->toBe(0);
});

test('failures are also counted per code across addresses (NFR-SEC-003)', function () {
    trackedProject();

    foreach (range(1, 5) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$attempt}"])
            ->post(route('tracker.open'), ['code' => 'TRB-7K2M', 'whatsapp' => '0899-0000-0000']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.99'])
        ->post(route('tracker.open'), ['code' => 'TRB-7K2M', 'whatsapp' => '0812-3456-7890'])
        ->assertSessionHasErrors(['code' => OpenTracker::TOO_MANY]);

    RateLimiter::clear('tracker:code:TRB-7K2M');
});

test('a session for one project never opens another, even of the same client (AC-F09-04)', function () {
    $projectA = trackedProject();
    $projectB = trackedProject('TRB-8M3N', $projectA->client);
    [, $token] = TrackerSession::start($projectA);

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.show', ['code' => $projectB->code]))
        ->assertRedirect(route('tracker.entry', ['kode' => 'TRB-8M3N']));
});

test('without a session the code is filled in on the entry page (TRK-001)', function () {
    trackedProject();

    $this->get(route('tracker.show', ['code' => 'trb-7k2m']))
        ->assertRedirect(route('tracker.entry', ['kode' => 'TRB-7K2M']));

    $this->get(route('tracker.entry', ['kode' => 'trb7k2m']))
        ->assertInertia(fn (Assert $page) => $page->component('tracker/entry')->where('code', 'TRB-7K2M'));
});

test('an expired session says so and asks for the number again', function () {
    $project = trackedProject();
    [$session, $token] = TrackerSession::start($project);
    $session->update(['expires_at' => now()->subMinute()]);

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.show', ['code' => $project->code]))
        ->assertRedirect(route('tracker.entry', ['kode' => $project->code]))
        ->assertSessionHas('trackerNotice', EnsureTrackerSession::EXPIRED);

    expect(TrackerSession::query()->count())->toBe(0);
});

test('rotating the code ends every client session (TRK-014)', function () {
    $owner = User::factory()->withStudio()->create();
    /** @var Team $studio */
    $studio = $owner->currentTeam;
    $client = Client::factory()->create(['team_id' => $studio->id, 'whatsapp_number' => '+6281234567890']);
    $project = trackedProject(client: $client);
    [, $token] = TrackerSession::start($project);

    $this->actingAs($owner)->post(route('projects.rotate-code', ['current_team' => $studio->slug, 'project' => $project->id]));

    expect($project->trackerSessions()->count())->toBe(0);

    $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))
        ->get(route('tracker.show', ['code' => $project->refresh()->code]))
        ->assertRedirect();
});

test('one device holds several projects and signs out of one (TRK-004, TRK-011)', function () {
    $projectA = trackedProject();
    $projectB = trackedProject('TRB-8M3N', $projectA->client);
    [, $tokenA] = TrackerSession::start($projectA);
    [, $tokenB] = TrackerSession::start($projectB);
    $cookie = json_encode([$tokenA, $tokenB]);

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->get(route('tracker.show', ['code' => 'TRB-7K2M']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('deviceProjects', 1)
            ->where('deviceProjects.0.code', 'TRB-8M3N'));

    $this->withCookie(TrackerSession::COOKIE, $cookie)
        ->post(route('tracker.leave', ['code' => 'TRB-7K2M']))
        ->assertRedirect(route('tracker.entry'));

    expect(TrackerSession::query()->pluck('project_id')->all())->toBe([$projectB->id]);
});

test('the entry page links the privacy notice, which exists (TRK-006, PUB-005)', function () {
    $this->get(route('tracker.entry'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('tracker/entry'));
    $this->get(route('privacy'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('privacy'));
});

test('a studio name cannot take a path the tracker uses', function (string $name) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('teams.store'), studioDetails(['name' => $name]))
        ->assertSessionHasErrors('name');
})->with(['lacak', 'Lacak.', 'Privasi']);
