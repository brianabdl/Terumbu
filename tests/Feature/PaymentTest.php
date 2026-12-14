<?php

use App\Enums\ActivityType;
use App\Enums\InstalmentKind;
use App\Enums\InstalmentStatus;
use App\Enums\ProjectStatus;
use App\Enums\StageStatus;
use App\Models\DesignVersion;
use App\Models\Instalment;
use App\Models\Payment;
use App\Models\RevisionPin;
use App\Models\Stage;
use App\Models\TrackerSession;
use App\Support\PaymentPlan;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('local'));

function paymentUrl(Instalment $instalment, string $name = 'payments.store', array $extra = []): string
{
    return route($name, ['current_team' => $instalment->project->team->slug, 'project' => $instalment->project_id, 'instalment' => $instalment->id, ...$extra]);
}

function dueInstalment(array $overrides = []): array
{
    CarbonImmutable::setTestNow('2027-01-10 03:00:00');
    [$project, , $users] = planProject('2027-01-04');
    $instalment = Instalment::factory()->create(['project_id' => $project->id, 'label' => 'Uang muka', 'amount' => 20_000_000, ...$overrides]);
    $instalment->load('project.team');

    return [$instalment, $users, $project];
}

test('an admin records a payment with a proof photo (PAY-008)', function () {
    [$instalment, $users, $project] = dueInstalment();

    $this->actingAs($users['admin'])
        ->post(paymentUrl($instalment), [
            'amount' => 12_000_000, 'paid_on' => '2027-01-09', 'method' => 'transfer', 'reference' => 'TRF-889',
            'proof' => UploadedFile::fake()->image('bukti.jpg', 800, 600),
        ])
        ->assertSessionHasNoErrors();

    $payment = Payment::query()->sole();

    expect($payment->amount)->toBe(12_000_000)
        ->and($payment->is_early)->toBeFalse()
        ->and($instalment->refresh()->paidAmount())->toBe(12_000_000)
        ->and($instalment->status())->toBe(InstalmentStatus::PartiallyPaid)
        ->and($project->activityEvents()->where('type', ActivityType::PaymentRecorded)->sole()->sentence())
        ->toContain('mencatat pembayaran Rp12.000.000 untuk termin Uang muka');

    Storage::disk('local')->assertExists($payment->proof_path);

    $this->actingAs($users['admin'])
        ->post(paymentUrl($instalment), ['amount' => 8_000_000, 'paid_on' => '2027-01-10', 'method' => 'cash'])
        ->assertSessionHasNoErrors();

    expect($instalment->refresh()->status())->toBe(InstalmentStatus::Paid);
});

test('a payment cannot exceed the unpaid balance (AC-F06-03)', function () {
    [$instalment, $users] = dueInstalment();

    $this->actingAs($users['owner'])
        ->post(paymentUrl($instalment), ['amount' => 25_000_000, 'paid_on' => '2027-01-09', 'method' => 'transfer'])
        ->assertSessionHasErrors(['amount' => 'Jumlah melebihi sisa termin ini (Rp20.000.000).']);

    expect(Payment::query()->count())->toBe(0);
});

test('the paid-on date cannot be in the future and payments before the trigger are early', function () {
    [$instalment, $users, $project] = dueInstalment();

    $this->actingAs($users['owner'])
        ->post(paymentUrl($instalment), ['amount' => 1_000_000, 'paid_on' => '2027-01-12', 'method' => 'transfer'])
        ->assertSessionHasErrors(['paid_on' => 'Tanggal bayar tidak boleh setelah hari ini.']);

    $scheduled = Instalment::factory()->create(['project_id' => $project->id, 'position' => 2, 'label' => 'Struktur', 'stage_id' => $project->stages()->first()?->id ?? Stage::factory()->create(['project_id' => $project->id])->id]);
    $scheduled->load('project.team');

    $this->actingAs($users['owner'])->post(paymentUrl($scheduled), ['amount' => 1_000_000, 'paid_on' => '2027-01-10', 'method' => 'transfer'])->assertSessionHasNoErrors();

    expect(Payment::query()->sole()->is_early)->toBeTrue();
});

test('members cannot record a payment (AC-F06-05)', function () {
    [$instalment, $users] = dueInstalment();

    $this->actingAs($users['member'])
        ->post(paymentUrl($instalment), ['amount' => 1_000_000, 'paid_on' => '2027-01-09', 'method' => 'transfer'])
        ->assertForbidden();
});

test('voiding keeps the payment, struck through, with who and why (AC-F06-04)', function () {
    [$instalment, $users, $project] = dueInstalment();
    $payment = Payment::factory()->create(['instalment_id' => $instalment->id, 'amount' => 20_000_000]);
    $url = paymentUrl($instalment, 'payments.void', ['payment' => $payment->id]);

    $this->actingAs($users['admin'])->post($url, ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($users['admin'])->post($url, ['reason' => 'Salah input jumlah'])->assertSessionHasNoErrors();

    expect($payment->refresh()->isVoided())->toBeTrue()
        ->and($payment->void_reason)->toBe('Salah input jumlah')
        ->and($instalment->refresh()->paidAmount())->toBe(0)
        ->and($instalment->status())->toBe($instalment->status() === InstalmentStatus::Overdue ? InstalmentStatus::Overdue : InstalmentStatus::Due)
        ->and($project->activityEvents()->where('type', ActivityType::PaymentVoided)->sole()->client_visible)->toBeTrue();

    $this->actingAs($users['admin'])->post($url, ['reason' => 'Lagi'])->assertSessionHasErrors('reason');
});

test('payments can be neither edited nor deleted (NFR-SEC-009)', function () {
    $payment = Payment::factory()->create();

    expect(fn () => $payment->update(['amount' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $payment->delete())->toThrow(LogicException::class);

    $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($route) => str_contains($route->uri(), 'payments') && in_array('DELETE', $route->methods(), true));

    expect($routes)->toHaveCount(0);
});

test('a paid instalment cannot be removed, cut or cancelled while it has payments (PAY-013)', function () {
    CarbonImmutable::setTestNow('2027-01-10 03:00:00');
    [$project, , $users] = planProject('2027-01-04');
    $first = Instalment::factory()->create(['project_id' => $project->id, 'label' => 'Uang muka', 'amount' => 250_000_000]);
    Instalment::factory()->create(['project_id' => $project->id, 'position' => 2, 'label' => 'Pelunasan', 'amount' => 250_000_000]);
    Payment::factory()->create(['instalment_id' => $first->id, 'amount' => 100_000_000]);
    $url = route('projects.payment-plan.update', ['current_team' => $project->team->slug, 'project' => $project->id]);

    $this->actingAs($users['owner'])->put($url, ['instalments' => [
        ['label' => 'Pelunasan', 'amount' => 500_000_000, 'term_days' => 7, 'id' => $project->instalments()->where('label', 'Pelunasan')->value('id')],
    ]])->assertSessionHasErrors(['instalments' => 'Termin "Uang muka" sudah ada pembayarannya, jadi tidak bisa dihapus.']);

    $this->actingAs($users['owner'])->put($url, ['instalments' => [
        ['id' => $first->id, 'label' => 'Uang muka', 'amount' => 50_000_000, 'term_days' => 7],
        ['label' => 'Pelunasan', 'amount' => 450_000_000, 'term_days' => 7],
    ]])->assertSessionHasErrors(['instalments.0.amount']);

    $this->actingAs($users['owner'])
        ->post(route('instalments.cancel', ['current_team' => $project->team->slug, 'project' => $project->id, 'instalment' => $first->id]), ['reason' => 'Batal'])
        ->assertSessionHasErrors(['reason' => 'Termin ini sudah ada pembayarannya. Batalkan pembayarannya dulu.']);
});

test('charging additional work makes a due instalment outside the plan check (AC-F05-03)', function () {
    CarbonImmutable::setTestNow('2027-01-10 03:00:00');
    [$member, $project, $stage] = designStage(StageStatus::InProgress);
    $version = DesignVersion::factory()->inReview()->create(['stage_id' => $stage->id]);
    $pin = RevisionPin::factory()->create(['design_version_id' => $version->id, 'number' => 7, 'is_additional_work' => true, 'additional_work_outcome' => 'pending']);
    $url = route('stages.pins.decision', ['current_team' => $project->team->slug, 'project' => $project->id, 'stage' => $stage->id, 'revisionPin' => $pin->id]);
    $owner = $project->team->owner();

    $this->actingAs($member)->post($url, ['decision' => 'charge', 'amount' => 2_500_000])->assertForbidden();
    $this->actingAs($owner)->post($url, ['decision' => 'charge', 'amount' => 5])->assertSessionHasErrors('amount');
    $this->actingAs($owner)->post($url, ['decision' => 'charge', 'amount' => 2_500_000])->assertSessionHasNoErrors();

    $instalment = $project->instalments()->sole();

    expect($instalment->label)->toBe('Pekerjaan tambahan: pin #7')
        ->and($instalment->kind)->toBe(InstalmentKind::AdditionalWork)
        ->and($instalment->amount)->toBe(2_500_000)
        ->and($instalment->load('project')->status())->toBe(InstalmentStatus::Due)
        ->and($pin->refresh()->additional_work_outcome)->toBe('charged')
        ->and(PaymentPlan::summary($project->refresh())['planTotal'])->toBe(2_500_000)
        ->and(PaymentPlan::shortfall($project))->toBe($project->value);

    $this->actingAs($owner)
        ->post(route('instalments.cancel', ['current_team' => $project->team->slug, 'project' => $project->id, 'instalment' => $instalment->id]), ['reason' => 'Disepakati gratis'])
        ->assertSessionHasNoErrors();

    expect($pin->refresh()->additional_work_outcome)->toBe('waived');
});

test('the client sees dibayar, sisa, payments and voided entries without staff names (PAY-011)', function () {
    [$instalment, , $project] = dueInstalment();
    Payment::factory()->create(['instalment_id' => $instalment->id, 'amount' => 5_000_000, 'recorded_by_name' => 'Rahasia Staf (Admin)']);
    Payment::factory()->create(['instalment_id' => $instalment->id, 'amount' => 3_000_000, 'voided_at' => now(), 'voided_by_name' => 'Rahasia Staf (Admin)', 'void_reason' => 'Salah input']);
    [, $token] = TrackerSession::start($project);

    $response = $this->withCookie(TrackerSession::COOKIE, json_encode([$token]))->get(route('tracker.show', ['code' => $project->code]));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('payments.paid', 5_000_000)
        ->where('payments.remaining', 15_000_000)
        ->has('payments.instalments.0.payments', 2)
        ->where('payments.instalments.0.payments.1.voidReason', 'Salah input'));

    expect(json_encode($response->viewData('page')['props']))->not->toContain('Rahasia Staf');
});

test('payments can still be recorded on a cancelled project', function () {
    [$instalment, $users, $project] = dueInstalment();
    $project->update(['status' => ProjectStatus::Cancelled]);

    $this->actingAs($users['owner'])
        ->post(paymentUrl($instalment), ['amount' => 1_000_000, 'paid_on' => '2027-01-09', 'method' => 'transfer'])
        ->assertSessionHasNoErrors();

    expect(Payment::query()->count())->toBe(1);
});
