<?php

use App\Enums\ActivityType;
use App\Enums\CostCategory;
use App\Enums\CostVisibility;
use App\Models\CostItem;
use App\Models\Project;
use App\Models\TrackerSession;
use App\Support\CostEstimate;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

function costsUrl(Project $project, string $name = 'projects.costs.update'): string
{
    return route($name, ['current_team' => $project->team->slug, 'project' => $project->id]);
}

function trackerCosts(Project $project): TestResponse
{
    [, $token] = TrackerSession::start($project);

    return test()->withCookie(TrackerSession::COOKIE, json_encode([$token]))->get(route('tracker.show', ['code' => $project->code]));
}

test('owners and admins save the estimate and members only read it (CST-001, 03)', function () {
    [$project, , $users] = planProject();
    $items = [
        ['category' => 'structure', 'description' => 'Pondasi dan sloof', 'estimated_amount' => 100_000_000, 'actual_amount' => 104_000_000],
        ['category' => 'architecture', 'description' => 'Dinding bata', 'estimated_amount' => 80_000_000, 'actual_amount' => null],
    ];

    $this->actingAs($users['member'])->put(costsUrl($project), ['items' => $items])->assertForbidden();
    $this->actingAs($users['member'])->get(costsUrl($project, 'projects.costs.edit'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canManage', false));
    $this->actingAs($users['admin'])->put(costsUrl($project), ['items' => $items])->assertSessionHasNoErrors();

    expect($project->costItems()->pluck('description')->all())->toBe(['Pondasi dan sloof', 'Dinding bata'])
        ->and($project->activityEvents()->where('type', ActivityType::CostUpdated)->sole()->sentence())
        ->toEndWith('memperbarui rincian biaya: 2 item, estimasi Rp180.000.000');

    // Saving the same list again writes nothing new.
    $saved = $project->costItems->map(fn (CostItem $item) => ['id' => $item->id, 'category' => $item->category->value, 'description' => $item->description, 'estimated_amount' => $item->estimated_amount, 'actual_amount' => $item->actual_amount])->all();
    $this->actingAs($users['admin'])->put(costsUrl($project), ['items' => $saved])->assertSessionHasNoErrors();

    expect($project->activityEvents()->where('type', ActivityType::CostUpdated)->count())->toBe(1);
});

test('amounts must be above zero and categories known (F07 §6)', function () {
    [$project, , $users] = planProject();

    $this->actingAs($users['owner'])
        ->put(costsUrl($project), ['items' => [['category' => 'structure', 'description' => 'Pondasi', 'estimated_amount' => 0]]])
        ->assertSessionHasErrors(['items.0.estimated_amount' => 'Jumlah harus lebih dari 0.']);
    $this->actingAs($users['owner'])
        ->put(costsUrl($project), ['items' => [['category' => 'ruang', 'description' => 'Pondasi', 'estimated_amount' => 5]]])
        ->assertSessionHasErrors('items.0.category');
});

test('totals and variance count only items with an actual amount (AC-F07-02)', function () {
    [$project] = planProject();
    CostItem::factory()->create(['project_id' => $project->id, 'category' => CostCategory::Structure, 'estimated_amount' => 100_000_000, 'actual_amount' => 104_000_000]);
    CostItem::factory()->create(['project_id' => $project->id, 'position' => 2, 'category' => CostCategory::Architecture, 'description' => 'Dinding', 'estimated_amount' => 80_000_000]);

    $summary = CostEstimate::for($project, withActual: true);

    expect($summary['estimatedTotal'])->toBe(180_000_000)
        ->and($summary['actualTotal'])->toBe(104_000_000)
        ->and($summary['actualCount'])->toBe(1)
        ->and($summary['varianceTotal'])->toBe(4_000_000)
        ->and($summary['categories'][0]['items'][0]['variance'])->toBe(4_000_000)
        ->and($summary['categories'][1]['items'][0]['variance'])->toBeNull();
});

test('with estimate only the client gets no actual or variance anywhere (AC-F07-01)', function () {
    [$project] = planProject();
    CostItem::factory()->create(['project_id' => $project->id, 'estimated_amount' => 100_000_000, 'actual_amount' => 104_123_457]);

    $response = trackerCosts($project);
    $props = $response->viewData('page')['props'];

    $response->assertInertia(fn (Assert $page) => $page->where('costs.estimatedTotal', 100_000_000)->where('costs.showsActual', false));

    expect(json_encode($props['costs']))->not->toContain('actual')->not->toContain('variance')
        ->and(json_encode($props))->not->toContain('104123457');
});

test('with estimate and actual the client sees both, and hidden removes the section (CST-004)', function () {
    [$project] = planProject();
    CostItem::factory()->create(['project_id' => $project->id, 'estimated_amount' => 100_000_000, 'actual_amount' => 104_000_000]);

    $project->update(['cost_visibility' => CostVisibility::EstimateAndActual]);
    trackerCosts($project)->assertInertia(fn (Assert $page) => $page
        ->where('costs.actualTotal', 104_000_000)
        ->where('costs.varianceTotal', 4_000_000)
        ->where('costs.showsActual', true));

    $project->update(['cost_visibility' => CostVisibility::Hidden]);
    trackerCosts($project)->assertInertia(fn (Assert $page) => $page->where('costs', null));
});

test('changing visibility is internal and a cost update follows the setting (CST-006)', function () {
    [$project, , $users] = planProject();
    $items = ['items' => [['category' => 'structure', 'description' => 'Pondasi', 'estimated_amount' => 50_000_000, 'actual_amount' => 52_000_000]]];

    $this->actingAs($users['member'])->patch(costsUrl($project, 'projects.costs.visibility'), ['visibility' => 'hidden'])->assertForbidden();
    $this->actingAs($users['owner'])->patch(costsUrl($project, 'projects.costs.visibility'), ['visibility' => 'nope'])->assertSessionHasErrors('visibility');
    $this->actingAs($users['owner'])->put(costsUrl($project), $items);
    $this->actingAs($users['owner'])->patch(costsUrl($project, 'projects.costs.visibility'), ['visibility' => 'hidden'])->assertSessionHasNoErrors();

    $items['items'][0]['estimated_amount'] = 60_000_000;
    $items['items'][0]['id'] = $project->costItems()->value('id');
    $this->actingAs($users['owner'])->put(costsUrl($project), $items);

    $events = $project->activityEvents()->where('type', ActivityType::CostUpdated)->oldest('id')->get();

    expect($events->pluck('client_visible')->all())->toBe([true, false])
        ->and($project->activityEvents()->where('type', ActivityType::CostVisibilityChanged)->sole()->client_visible)->toBeFalse()
        ->and(json_encode($events->pluck('data')))->not->toContain('52000000');
});
