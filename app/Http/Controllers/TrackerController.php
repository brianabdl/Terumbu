<?php

namespace App\Http\Controllers;

use App\Actions\Activity\RecordActivity;
use App\Actions\Tracker\OpenTracker;
use App\Enums\ActivityCategory;
use App\Enums\ActivityType;
use App\Enums\CostVisibility;
use App\Enums\InstalmentStatus;
use App\Enums\ProjectStatus;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Http\Requests\Tracker\OpenTrackerRequest;
use App\Models\ActivityEvent;
use App\Models\Instalment;
use App\Models\Project;
use App\Models\TrackerSession;
use App\Support\CostEstimate;
use App\Support\PaymentPlan;
use App\Support\PrivateFiles;
use App\Support\RevisionRounds;
use App\Support\Rupiah;
use App\Support\StageTimeline;
use App\Support\WhatsApp;
use App\Support\Wib;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * *Lacak proyek* (F09): the client's way in without an account, and their
 * project page. Everything here is scoped to the one project of the
 * device's session, and only client-visible data reaches the props
 * (TRK-012).
 */
class TrackerController extends Controller
{
    public function entry(Request $request): Response
    {
        $code = Project::normalizeCode($request->string('kode')->toString());

        return Inertia::render('tracker/entry', [
            'code' => $code ?? '',
            'notice' => $request->session()->get('trackerNotice'),
            'deviceProjects' => $this->deviceProjects($request),
        ]);
    }

    public function open(OpenTrackerRequest $request, OpenTracker $openTracker): RedirectResponse
    {
        [$session, $token] = $openTracker->handle(
            $request->string('code')->toString(),
            $request->string('whatsapp')->toString(),
            (string) $request->ip(),
        );

        return to_route('tracker.show', ['code' => $session->project->code])
            ->withCookie(TrackerSession::cookieFor($request, [...TrackerSession::tokensOf($request), $token]));
    }

    public function show(Request $request, RecordActivity $recordActivity): Response
    {
        /** @var TrackerSession $session */
        $session = $request->attributes->get('trackerSession');
        $project = $session->project->loadCount([
            'stages',
            'stages as completed_stages_count' => fn (Builder $query) => $query->where('status', StageStatus::Completed),
        ]);

        $this->recordOpened($session, $recordActivity);

        $stages = StageTimeline::for($project);
        $category = ActivityCategory::tryFrom($request->string('kategori')->toString());
        $studio = $project->team;

        return Inertia::render('tracker/show', [
            'studio' => [
                'name' => $studio->name,
                'logoUrl' => $studio->logoUrl(),
                'chatUrl' => $studio->whatsapp_number === null ? null : WhatsApp::chatUrl(
                    $studio->whatsapp_number,
                    "Halo {$studio->name}, saya {$session->client->name} dari proyek {$project->code}.",
                ),
            ],
            'project' => [
                'code' => $project->code,
                'title' => $project->title,
                'status' => $project->status->value,
                'statusReason' => $project->status_reason,
                'isLate' => $project->isLate(),
                'targetDate' => $project->target_date->toDateString(),
                'progress' => $project->progress(),
                'statusLine' => $this->statusLine($project, $stages),
            ],
            'client' => [
                'name' => $session->client->name,
                'whatsapp' => WhatsApp::mask($session->client->whatsapp_number),
            ],
            'stages' => $stages,
            'payments' => $this->paymentsForClient($project),
            'costs' => $this->costsForClient($project),
            'nextAction' => $project->status === ProjectStatus::Active ? $this->nextAction($project, $stages) : null,
            'history' => $project->activityEvents()
                ->clientVisible()
                ->when($category, fn (Builder|HasMany $query) => $query->where('category', $category))
                ->newestFirst()
                ->paginate(25, pageName: 'riwayat')
                ->withQueryString()
                ->through(fn (ActivityEvent $event) => $event->toTimelineItem()),
            'historyCategories' => array_map(
                fn (ActivityCategory $item) => ['value' => $item->value, 'label' => $item->label()],
                ActivityCategory::cases(),
            ),
            'historyCategory' => $category?->value,
            'deviceProjects' => $this->deviceProjects($request)->reject(fn (array $item) => $item['code'] === $project->code)->values(),
        ]);
    }

    /**
     * The payment summary the client sees (PAY-011): the same numbers and
     * rows as the studio, without the names of who recorded or voided a
     * payment (TRK-012).
     *
     * @return array<string, mixed>
     */
    private function paymentsForClient(Project $project): array
    {
        $summary = PaymentPlan::summary($project);
        $summary['instalments'] = array_map(function (array $row) {
            $row['payments'] = array_map(fn (array $payment) => array_diff_key($payment, array_flip(['recordedBy', 'voidedBy'])), $row['payments']);

            return $row;
        }, $summary['instalments']);

        return $summary;
    }

    /**
     * The cost estimate as far as the studio chose to show it (CST-004,
     * CST-005). Actual amounts and variances are not even built unless the
     * setting allows them, so they never reach the page data (AC-F07-01).
     *
     * @return array<string, mixed>|null
     */
    private function costsForClient(Project $project): ?array
    {
        if ($project->cost_visibility === CostVisibility::Hidden || ! $project->costItems()->exists()) {
            return null;
        }

        return [
            ...CostEstimate::for($project, withActual: $project->cost_visibility === CostVisibility::EstimateAndActual),
            'showsActual' => $project->cost_visibility === CostVisibility::EstimateAndActual,
        ];
    }

    /**
     * `tracker.opened`, once per session per WIB day (F09 §7), so the
     * studio sees when the client last looked (TRK-015).
     */
    private function recordOpened(TrackerSession $session, RecordActivity $recordActivity): void
    {
        $today = Wib::today();

        if ($session->last_opened_on?->isSameDay($today)) {
            return;
        }

        $session->forceFill(['last_opened_on' => $today->toDateString()])->save();
        $recordActivity->handle($session->project, ActivityType::TrackerOpened, [], $session->project, $session->client);
    }

    /**
     * Where the project stands in one line (TRK-008), e.g.
     * `Tahap 3 dari 8: Desain 3D, menunggu persetujuan Anda`. The stage
     * waiting on the client comes first, then the one being worked on.
     *
     * @param  array<int, array<string, mixed>>  $stages
     */
    private function statusLine(Project $project, array $stages): string
    {
        $current = collect($stages)->firstWhere('status', StageStatus::AwaitingApproval->value)
            ?? collect($stages)->firstWhere('status', StageStatus::InProgress->value)
            ?? collect($stages)->firstWhere('status', StageStatus::Pending->value);

        if ($project->status === ProjectStatus::Completed || $current === null) {
            return 'Semua tahap selesai';
        }

        $state = match ($current['status']) {
            StageStatus::AwaitingApproval->value => 'menunggu persetujuan Anda',
            StageStatus::InProgress->value => 'sedang dikerjakan',
            default => 'belum dimulai',
        };

        return "Tahap {$current['position']} dari ".count($stages).": {$current['name']}, {$state}";
    }

    /**
     * The single most urgent thing for the client to do (TRK-009): a design
     * version to review comes first, then any other stage awaiting
     * approval, then an overdue or due instalment.
     *
     * @param  array<int, array<string, mixed>>  $stages
     * @return array<string, mixed>|null
     */
    private function nextAction(Project $project, array $stages): ?array
    {
        $review = $project->stages()
            ->where('kind', StageKind::Design)
            ->whereIn('status', [StageStatus::AwaitingApproval, StageStatus::InProgress])
            ->whereHas('inReviewVersion')
            ->with('inReviewVersion')
            ->first();

        if ($review !== null && $review->inReviewVersion !== null) {
            return [
                'type' => 'design_review',
                'stageId' => $review->id,
                'title' => "{$review->name} versi {$review->inReviewVersion->number} siap ditinjau",
                'rounds' => RevisionRounds::for($review)['label'],
                'posterUrl' => $review->inReviewVersion->poster_path === null ? null : PrivateFiles::url($review->inReviewVersion->poster_path),
            ];
        }

        $awaiting = collect($stages)->first(fn (array $stage) => $stage['status'] === StageStatus::AwaitingApproval->value
            && $stage['kind'] !== StageKind::Design->value);

        if ($awaiting !== null) {
            return ['type' => 'stage_approval', 'stageId' => $awaiting['id']];
        }

        // Then the instalment to pay: overdue before merely due (TRK-009).
        $instalments = $project->instalments()->with('stage')->get()
            ->each(fn (Instalment $instalment) => $instalment->setRelation('project', $project));

        foreach ([InstalmentStatus::Overdue, InstalmentStatus::Due] as $status) {
            $instalment = $instalments->first(fn (Instalment $item) => $item->status() === $status);

            if ($instalment !== null) {
                return [
                    'type' => 'instalment',
                    'status' => $status->value,
                    'title' => "Termin {$instalment->label}",
                    'amount' => Rupiah::format($instalment->amount),
                    'dueDate' => $instalment->dueDate()?->toDateString(),
                ];
            }
        }

        return null;
    }

    /**
     * *Keluar dari perangkat ini* (TRK-011): ends this project's session on
     * this device only.
     */
    public function leave(Request $request): RedirectResponse
    {
        /** @var TrackerSession $session */
        $session = $request->attributes->get('trackerSession');
        $session->delete();

        $remaining = array_values(array_filter(
            TrackerSession::tokensOf($request),
            fn (string $token) => TrackerSession::hash($token) !== $session->token_hash,
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Anda sudah keluar dari proyek ini di perangkat ini.']);

        return to_route('tracker.entry')->withCookie(TrackerSession::cookieFor($request, $remaining));
    }

    /**
     * The projects this device can still open, for the switcher (TRK-004).
     *
     * @return Collection<int, array{code: string, title: string, studioName: string}>
     */
    private function deviceProjects(Request $request): Collection
    {
        $tokens = TrackerSession::tokensOf($request);

        if ($tokens === []) {
            return collect();
        }

        return TrackerSession::query()
            ->forTokens($tokens)
            ->active()
            ->with('project.team')
            ->get()
            ->unique('project_id')
            ->map(fn (TrackerSession $session) => [
                'code' => $session->project->code,
                'title' => $session->project->title,
                'studioName' => $session->project->team->name,
            ])
            ->values();
    }
}
