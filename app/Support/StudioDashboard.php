<?php

namespace App\Support;

use App\Enums\InstalmentStatus;
use App\Enums\PinStatus;
use App\Enums\ProjectStatus;
use App\Enums\RoundType;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\ActivityEvent;
use App\Models\Instalment;
use App\Models\Project;
use App\Models\RevisionPin;
use App\Models\Stage;
use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * *Beranda* (F11): what needs the studio, its health in one row of counts,
 * its running projects and recent activity. Everything is read live from
 * the studio's own records (F11 §4, invariant 5), with a fixed number of
 * queries however many projects there are (NFR-PERF-006).
 */
final class StudioDashboard
{
    public const int NEEDS_ACTION_SHOWN = 10;

    public const int STALE_SITE_DAYS = 7;

    /**
     * @return array<string, mixed>
     */
    public static function for(Team $studio, bool $withMoney, bool $allNeedsAction = false): array
    {
        /** @var Collection<int, Project> $running */
        $running = $studio->projects()
            ->whereIn('status', [ProjectStatus::Active, ProjectStatus::OnHold])
            ->with([
                'client:id,name',
                'stages' => fn ($query) => $query->with(['inReviewVersion', 'designVersions:id,stage_id,round_type', 'updates:id,stage_id,happened_on,hidden_at']),
                'instalments.payments',
            ])
            ->get()
            ->each(function (Project $project) {
                $project->instalments->each(fn (Instalment $instalment) => $instalment->setRelation('project', $project)
                    ->setRelation('stage', $project->stages->firstWhere('id', $instalment->stage_id)));
                $project->setAttribute('stages_count', $project->stages->count());
                $project->setAttribute('completed_stages_count', $project->stages->where('status', StageStatus::Completed)->count());
            });

        $pins = RevisionPin::query()
            ->whereIn('stage_id', $running->flatMap->stages->pluck('id'))
            ->where('is_internal', false)
            ->whereIn('status', [PinStatus::Open, PinStatus::InProgress])
            ->latest('id')
            ->get();

        $needsAction = self::needsAction($running, $pins);
        $instalments = $running->flatMap->instalments->filter(fn (Instalment $instalment) => in_array($instalment->status(), [InstalmentStatus::Due, InstalmentStatus::Overdue, InstalmentStatus::PartiallyPaid], true) && $instalment->dueDate() !== null);
        $designStages = $running->where('status', ProjectStatus::Active)->flatMap->stages
            ->filter(fn (Stage $stage) => $stage->kind === StageKind::Design && $stage->status !== StageStatus::Completed);

        return [
            'needsAction' => $allNeedsAction ? $needsAction : array_slice($needsAction, 0, self::NEEDS_ACTION_SHOWN),
            'needsActionTotal' => count($needsAction),
            'counts' => [
                'active' => $running->where('status', ProjectStatus::Active)->count(),
                'late' => $running->filter(fn (Project $project) => $project->isLate())->count(),
                'designReview' => $running->where('status', ProjectStatus::Active)
                    ->filter(fn (Project $project) => $project->stages->contains(fn (Stage $stage) => $stage->status === StageStatus::AwaitingApproval && $stage->inReviewVersion !== null))
                    ->count(),
                'openPins' => $pins->count(),
                'openPinProjects' => $running->filter(fn (Project $project) => $pins->whereIn('stage_id', $project->stages->pluck('id'))->isNotEmpty())->count(),
                'roundsUsed' => $designStages->sum(fn (Stage $stage) => $stage->designVersions->where('round_type', RoundType::Round)->count()),
                'roundsAllowed' => (int) $designStages->sum('revision_allowance'),
                'unpaid' => $instalments->count(),
                'unpaidProjects' => $instalments->pluck('project_id')->unique()->count(),
            ],
            'money' => $withMoney ? [
                'due' => (int) $instalments->filter(fn (Instalment $instalment) => $instalment->dueDate()?->gte(Wib::today()) === true)->sum(fn (Instalment $instalment) => $instalment->unpaidAmount()),
                'overdue' => (int) $instalments->filter(fn (Instalment $instalment) => $instalment->dueDate()?->lt(Wib::today()) === true)->sum(fn (Instalment $instalment) => $instalment->unpaidAmount()),
            ] : null,
            'projects' => $running
                ->sortBy([fn (Project $a, Project $b) => $b->isLate() <=> $a->isLate(), fn (Project $a, Project $b) => $a->target_date <=> $b->target_date])
                ->map(fn (Project $project) => $project->toCard())
                ->values()
                ->all(),
            'activity' => ActivityEvent::query()
                ->whereIn('project_id', $studio->projects()->select('id'))
                ->with('project:id,title')
                ->newestFirst()
                ->limit(20)
                ->get()
                ->map(fn (ActivityEvent $event) => [...$event->toTimelineItem(), 'projectId' => $event->project_id, 'projectTitle' => $event->project->title])
                ->all(),
            'hasProjects' => $studio->projects()->exists(),
        ];
    }

    /**
     * The DSH-001 items in their type order, newest first within each type.
     *
     * @param  Collection<int, Project>  $running
     * @param  SupportCollection<int, RevisionPin>  $pins
     * @return array<int, array<string, mixed>>
     */
    private static function needsAction(Collection $running, SupportCollection $pins): array
    {
        $projectOf = fn (int $stageId) => $running->first(fn (Project $project) => $project->stages->contains('id', $stageId));
        $stageOf = fn (int $stageId) => $running->flatMap->stages->firstWhere('id', $stageId);
        $items = [];
        $pinItem = function (RevisionPin $pin, string $type, string $issue) use ($projectOf, $stageOf) {
            $project = $projectOf($pin->stage_id);

            return [
                'type' => $type,
                'label' => $type === 'pin' ? 'Revisi baru' : 'Pekerjaan tambahan',
                'projectId' => $project->id,
                'projectTitle' => $project->title,
                'issue' => $issue,
                'stageId' => $pin->stage_id,
                'stageName' => $stageOf($pin->stage_id)?->name,
            ];
        };

        foreach ($pins->whereNull('seen_at')->where('status', PinStatus::Open) as $pin) {
            $items[] = $pinItem($pin, 'pin', "pin #{$pin->number}");
        }

        foreach ($pins->where('is_additional_work', true)->where('additional_work_outcome', 'pending') as $pin) {
            $items[] = $pinItem($pin, 'additional_work', "pin #{$pin->number} menunggu keputusan");
        }

        $today = Wib::today();

        foreach ($running->flatMap->stages->filter(fn (Stage $stage) => $stage->isOverdue())->sortByDesc('due_date') as $stage) {
            $project = $projectOf($stage->id);
            $items[] = ['type' => 'stage_overdue', 'label' => 'Tahap terlambat', 'projectId' => $project->id, 'projectTitle' => $project->title, 'issue' => "{$stage->name}, tenggat ".Wib::date($stage->due_date), 'stageId' => null, 'stageName' => null];
        }

        $instalments = $running->flatMap->instalments;

        foreach ([[InstalmentStatus::Overdue, 'instalment_overdue', 'Termin lewat jatuh tempo'], [InstalmentStatus::Due, 'instalment_due', 'Termin jatuh tempo']] as [$status, $type, $label]) {
            foreach ($instalments->filter(fn (Instalment $instalment) => $instalment->status() === $status)->sortByDesc(fn (Instalment $instalment) => $instalment->dueDate()) as $instalment) {
                $items[] = ['type' => $type, 'label' => $label, 'projectId' => $instalment->project_id, 'projectTitle' => $instalment->project->title, 'issue' => "{$instalment->label}, ".Rupiah::format($instalment->unpaidAmount()), 'stageId' => null, 'stageName' => null];
            }
        }

        $quietSince = $today->subDays(self::STALE_SITE_DAYS);

        foreach ($running->where('status', ProjectStatus::Active)->flatMap->stages as $stage) {
            if ($stage->kind !== StageKind::Construction || $stage->status !== StageStatus::InProgress) {
                continue;
            }

            $latest = $stage->updates->whereNull('hidden_at')->max('happened_on') ?? $stage->started_at;

            if ($latest === null || $latest->lt($quietSince)) {
                $project = $projectOf($stage->id);
                $items[] = ['type' => 'site_quiet', 'label' => 'Belum ada kabar lapangan', 'projectId' => $project->id, 'projectTitle' => $project->title, 'issue' => "{$stage->name}, lebih dari ".self::STALE_SITE_DAYS.' hari', 'stageId' => null, 'stageName' => null];
            }
        }

        return $items;
    }
}
