<?php

namespace App\Support;

use App\Enums\ActivityType;
use App\Enums\StageStatus;
use App\Models\ActivityEvent;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageUpdate;
use App\Models\StageUpdatePhoto;
use App\Models\User;

/**
 * A project's stages as the timeline shows them, to the studio and to the
 * client alike: nothing in it is internal (STG-017, TRK-012).
 */
final class StageTimeline
{
    /**
     * The stage timeline (F03): each stage with its dates, the gate holding
     * it back, the client's latest revision note while it is being reworked,
     * and the notes and photos posted on it.
     *
     * With a viewer from the studio, hidden updates are included with
     * their reason and edit history; without one (the client) they are not
     * (SIT-005, TRK-012).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function for(Project $project, ?User $viewer = null): array
    {
        $forStudio = $viewer !== null;
        $canModerate = $forStudio && $viewer->can('moderateSiteUpdates', $project);
        $stages = $project->stages()
            ->with(['updates' => fn ($query) => $forStudio ? $query->with('edits') : $query->visibleToClient(), 'updates.photos'])
            ->withCount(['designVersions as published_versions_count' => fn ($query) => $query->whereNotNull('number')])
            ->get()
            ->each(fn (Stage $stage) => $stage->setRelation('project', $project));

        $revisionNotes = $project->activityEvents()
            ->where('type', ActivityType::StageRevisionRequested)
            ->where('subject_type', (new Stage)->getMorphClass())
            ->oldest('occurred_at')
            ->oldest('id')
            ->get()
            ->mapWithKeys(fn (ActivityEvent $event) => [$event->subject_id => $event->data['note'] ?? null]);

        return $stages->map(fn (Stage $stage) => [
            'id' => $stage->id,
            'position' => $stage->position,
            'name' => $stage->name,
            'kind' => $stage->kind->value,
            'kindLabel' => $stage->kind->label(),
            'requiresApproval' => $stage->requires_approval,
            'status' => $stage->status->value,
            'statusLabel' => $stage->status->label(),
            'dueDate' => $stage->due_date?->toDateString(),
            'isOverdue' => $stage->isOverdue(),
            'startedAt' => $stage->started_at?->toIso8601String(),
            'completedAt' => $stage->completed_at?->toIso8601String(),
            'blockedBy' => $stage->status === StageStatus::Pending ? $stage->blockingGateIn($stages)?->name : null,
            'revisionNote' => $stage->status === StageStatus::InProgress ? $revisionNotes->get($stage->id) : null,
            'publishedVersions' => (int) $stage->getAttribute('published_versions_count'),
            'approvalStatement' => $stage->status === StageStatus::AwaitingApproval ? $stage->approvalStatement() : null,
            'latestUpdateOn' => $stage->updates->reject(fn (StageUpdate $update) => $update->isHidden())->first()?->happened_on?->toDateString(),
            'updates' => $stage->updates->map(fn (StageUpdate $update) => [
                'id' => $update->id,
                'authorName' => $update->author_name,
                'note' => $update->note,
                'happenedOn' => ($update->happened_on ?? $update->created_at)->toDateString(),
                'postedAt' => $update->created_at->toIso8601String(),
                'editedAt' => $update->edited_at?->toIso8601String(),
                'photos' => $update->photos->map(fn (StageUpdatePhoto $photo) => $photo->toLinks()),
                ...($forStudio ? [
                    'canEdit' => ! $update->isHidden() && ($canModerate || $update->user_id === $viewer->id),
                    'hidden' => $update->isHidden() ? ['reason' => $update->hidden_reason, 'by' => $update->hidden_by_name] : null,
                    'edits' => $update->edits->map(fn ($edit) => [
                        'editor' => $edit->editor_name,
                        'at' => $edit->edited_at->toIso8601String(),
                        'previousNote' => $edit->previous_note,
                        'photosRemoved' => $edit->photos_removed,
                    ])->all(),
                ] : []),
            ]),
        ])->all();
    }
}
