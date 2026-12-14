<?php

namespace App\Support;

use App\Enums\ActivityType;
use App\Enums\ProjectStatus;
use App\Enums\RoundType;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Models\ActivityEvent;
use App\Models\Approval;
use App\Models\Project;
use App\Models\Stage;
use App\Models\Team;
use Carbon\CarbonImmutable;

/**
 * A studio's track record, computed only from its records (F12, REP-003):
 * nothing here can be typed in by the studio. Every figure carries its
 * sample size, and small samples say so instead of showing a rate
 * (REP-004). No client detail, amount or site photo is ever part of it
 * (REP-006).
 */
final class TrackRecord
{
    public const int MIN_SAMPLE = 3;

    /**
     * @return array<string, mixed>
     */
    public static function for(Team $studio): array
    {
        $completed = $studio->projects()->where('status', ProjectStatus::Completed)->get();
        $completedIds = $completed->pluck('id');
        $enough = $completed->count() >= self::MIN_SAMPLE;

        $onTime = $completed->filter(fn (Project $project) => $project->completed_at !== null
            && CarbonImmutable::parse($project->completed_at->copy()->setTimezone(Wib::TIMEZONE)->toDateString())->lte($project->target_date))->count();

        $extended = ActivityEvent::query()
            ->whereIn('project_id', $completedIds)
            ->where('type', ActivityType::ProjectTargetDateChanged)
            ->get()
            ->filter(fn (ActivityEvent $event) => ($event->data['new'] ?? '') > ($event->data['old'] ?? ''))
            ->pluck('project_id')
            ->unique()
            ->count();

        $designStages = Stage::query()
            ->whereIn('project_id', $studio->projects()->select('id'))
            ->where('kind', StageKind::Design)
            ->where('status', StageStatus::Completed)
            ->whereHas('approval')
            ->withCount([
                'designVersions as rounds_count' => fn ($query) => $query->where('round_type', RoundType::Round),
                'designVersions as extra_rounds_count' => fn ($query) => $query->where('round_type', RoundType::Additional),
            ])
            ->get();

        $approvals = Approval::query()
            ->whereHas('stage', fn ($query) => $query->whereIn('project_id', $studio->projects()->select('id')))
            ->count();

        return [
            'completed' => $completed->count(),
            'cancelled' => $studio->projects()->where('status', ProjectStatus::Cancelled)->count(),
            'onTime' => [
                'value' => $enough ? (int) round($onTime / $completed->count() * 100) : null,
                'sample' => $completed->count(),
            ],
            'extended' => [
                'value' => $enough ? (int) round($extended / $completed->count() * 100) : null,
                'sample' => $completed->count(),
            ],
            'approvals' => $approvals,
            'rounds' => [
                'value' => $enough && $designStages->isNotEmpty() ? round($designStages->avg('rounds_count'), 1) : null,
                'extra' => $designStages->isNotEmpty() ? round($designStages->avg('extra_rounds_count'), 1) : null,
                'sample' => $designStages->count(),
            ],
            'projects' => $completed->sortByDesc('completed_at')->map(fn (Project $project) => [
                'id' => $project->id,
                'title' => $project->public_title,
                'type' => $project->type->label(),
                'city' => $project->city,
                'year' => $project->completed_at?->year,
                'coverUrl' => $project->public_cover_path === null ? null : PrivateFiles::url($project->public_cover_path),
            ])->values()->all(),
        ];
    }
}
