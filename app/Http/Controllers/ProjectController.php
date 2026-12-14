<?php

namespace App\Http\Controllers;

use App\Actions\Projects\CreateProject;
use App\Enums\ActivityCategory;
use App\Enums\InstalmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\ShareTemplate;
use App\Enums\StageKind;
use App\Enums\StageStatus;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Http\Requests\Stages\StoreStageUpdateRequest;
use App\Models\ActivityEvent;
use App\Models\Client;
use App\Models\Project;
use App\Models\StageTemplate;
use App\Models\Team;
use App\Support\PaymentPlan;
use App\Support\Rupiah;
use App\Support\ShareMessage;
use App\Support\StageTimeline;
use App\Support\WhatsApp;
use App\Support\Wib;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * *Proyek*: the studio's projects (F02).
 */
class ProjectController extends Controller
{
    /**
     * The list filters (PRJ-014), in the order they are shown. Each key is a
     * Project::scopeListFilter() filter.
     *
     * @var array<string, string>
     */
    private const array FILTERS = [
        'all' => 'Semua',
        'active' => 'Berjalan',
        'late' => 'Terlambat',
        'on_hold' => 'Ditunda',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const int PER_PAGE = 24;

    public function index(Request $request, Team $currentTeam): Response
    {
        Gate::authorize('viewAny', [Project::class, $currentTeam]);

        $filter = array_key_exists($request->string('status')->toString(), self::FILTERS)
            ? $request->string('status')->toString()
            : 'all';
        $search = trim($request->string('q')->toString());

        $projects = $currentTeam->projects()
            ->with('client:id,name')
            ->withCount([
                'stages',
                'stages as completed_stages_count' => fn (Builder $query) => $query->where('status', StageStatus::Completed),
            ])
            ->listFilter($filter)
            ->when($search !== '', fn (Builder $query) => $query->search($search))
            ->orderBy('target_date')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Project $project) => $this->toCard($project));

        return Inertia::render('projects/index', [
            'projects' => $projects,
            'filters' => collect(self::FILTERS)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'count' => $currentTeam->projects()->listFilter($key)->count(),
            ])->values(),
            'activeFilter' => $filter,
            'search' => $search,
            'canCreate' => $request->user()->can('create', [Project::class, $currentTeam]),
        ]);
    }

    public function create(Team $currentTeam): Response
    {
        Gate::authorize('create', [Project::class, $currentTeam]);

        return Inertia::render('projects/create', [
            'clients' => $currentTeam->clients()->orderBy('name')->get()->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'whatsappNumber' => $client->whatsapp_number,
                'whatsappDisplay' => WhatsApp::display($client->whatsapp_number),
            ]),
            'templates' => $currentTeam->stageTemplates()->active()->withCount('stages')->orderBy('name')->get()
                ->map(fn (StageTemplate $template) => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'stageCount' => $template->stages_count,
                ]),
            'types' => ProjectType::options(),
            'today' => Wib::today()->toDateString(),
        ]);
    }

    public function store(StoreProjectRequest $request, Team $currentTeam, CreateProject $createProject): RedirectResponse
    {
        Gate::authorize('create', [Project::class, $currentTeam]);

        /** @var array{client_id?: int|null, client_name?: string|null, client_whatsapp?: string|null, title: string, type: string, address: string, city: string, value: int, start_date: string, target_date: string, stage_template_id: int} $input */
        $input = $request->validated();

        $project = $createProject->handle($currentTeam, $request->user(), $input);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Proyek disimpan.']);

        return to_route('projects.show', ['current_team' => $currentTeam->slug, 'project' => $project->id]);
    }

    public function show(Request $request, Team $currentTeam, Project $project): Response
    {
        Gate::authorize('view', $project);

        $category = ActivityCategory::tryFrom($request->string('kategori')->toString());

        $project->load('client')->loadCount([
            'stages',
            'stages as completed_stages_count' => fn (Builder $query) => $query->where('status', StageStatus::Completed),
        ]);

        return Inertia::render('projects/show', [
            'project' => [
                ...$this->toCard($project),
                'address' => $project->address,
                'value' => $project->value,
                'startDate' => $project->start_date->toDateString(),
                'statusReason' => $project->status_reason,
                'completedAt' => $project->completed_at?->toIso8601String(),
                'clientWhatsapp' => WhatsApp::display($project->client->whatsapp_number),
                'clientLastSeenAt' => $project->trackerSessions()->whereNotNull('last_seen_at')
                    ->latest('last_seen_at')->first()?->last_seen_at?->toIso8601String(),
            ],
            'stages' => StageTimeline::for($project, $request->user()),
            'history' => $project->activityEvents()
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
            'types' => ProjectType::options(),
            'can' => [
                'update' => $request->user()->can('update', $project),
                'cancel' => $request->user()->can('cancel', $project),
                'workOnStages' => $request->user()->can('workOnStages', $project),
                'managePayments' => $request->user()->can('managePayments', $project),
                'recordPayments' => $request->user()->can('recordPayments', $project),
                'moderateSiteUpdates' => $request->user()->can('moderateSiteUpdates', $project),
            ],
            'payments' => PaymentPlan::summary($project),
            'costs' => [
                'estimatedTotal' => (int) $project->costItems()->sum('estimated_amount'),
                'itemCount' => $project->costItems()->count(),
                'visibilityLabel' => $project->cost_visibility->label(),
            ],
            'paymentMethods' => PaymentMethod::options(),
            'today' => Wib::today()->toDateString(),
            'maxPhotos' => StoreStageUpdateRequest::MAX_PHOTOS,
            'share' => $this->shareFor($project),
        ]);
    }

    public function update(UpdateProjectRequest $request, Team $currentTeam, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Proyek disimpan.']);

        return back();
    }

    /**
     * The WhatsApp messages the studio can send now (F10, WAS-004): the
     * welcome message always, a nudge for each stage waiting on the client,
     * and a thank-you once the project is complete. The browser builds the
     * `wa.me` link, so the member can edit the text first (WAS-005).
     *
     * @return array{number: string, messages: array<int, array{key: string, template: string, stageId: int|null, label: string, text: string, instalmentId?: int}>}
     */
    private function shareFor(Project $project): array
    {
        $project->loadMissing(['client', 'team']);
        $messages = [[
            'key' => 'project_created',
            'template' => ShareTemplate::ProjectCreated->value,
            'stageId' => null,
            'label' => 'Kirim ke klien',
            'text' => ShareMessage::text(ShareTemplate::ProjectCreated, $project),
        ]];

        foreach ($project->stages as $stage) {
            if ($stage->status === StageStatus::AwaitingApproval && $stage->kind !== StageKind::Design) {
                $messages[] = [
                    'key' => "approval_needed:{$stage->id}",
                    'template' => ShareTemplate::ApprovalNeeded->value,
                    'stageId' => $stage->id,
                    'label' => 'Kirim ke klien',
                    'text' => ShareMessage::text(ShareTemplate::ApprovalNeeded, $project, ['stage' => $stage->name]),
                ];
            }
        }

        foreach ($project->stages as $stage) {
            if ($stage->kind === StageKind::Construction && $stage->updates()->visibleToClient()->exists()) {
                $messages[] = [
                    'key' => "site_update:{$stage->id}",
                    'template' => ShareTemplate::SiteUpdate->value,
                    'stageId' => $stage->id,
                    'label' => 'Kirim kabar ke klien',
                    'text' => ShareMessage::text(ShareTemplate::SiteUpdate, $project, ['stage' => $stage->name]),
                ];
            }
        }

        foreach ($project->instalments as $instalment) {
            $instalment->setRelation('project', $project);

            if (in_array($instalment->status(), [InstalmentStatus::Due, InstalmentStatus::Overdue], true)) {
                $messages[] = [
                    'key' => "payment_due:{$instalment->id}",
                    'template' => ShareTemplate::PaymentDue->value,
                    'stageId' => null,
                    'instalmentId' => $instalment->id,
                    'label' => 'Kirim pengingat',
                    'text' => ShareMessage::text(ShareTemplate::PaymentDue, $project, [
                        'instalment' => $instalment->label,
                        'amount' => Rupiah::format($instalment->amount),
                        'due_date' => Wib::date($instalment->dueDate() ?? Wib::today()),
                    ]),
                ];
            }
        }

        if ($project->status === ProjectStatus::Completed) {
            $messages[] = [
                'key' => 'project_completed',
                'template' => ShareTemplate::ProjectCompleted->value,
                'stageId' => null,
                'label' => 'Kirim ke klien',
                'text' => ShareMessage::text(ShareTemplate::ProjectCompleted, $project),
            ];
        }

        return ['number' => ltrim($project->client->whatsapp_number, '+'), 'messages' => $messages];
    }

    /**
     * What a project card shows (DESIGN.md §8).
     *
     * @return array<string, mixed>
     */
    private function toCard(Project $project): array
    {
        return [
            'id' => $project->id,
            'code' => $project->code,
            'title' => $project->title,
            'type' => $project->type->value,
            'typeLabel' => $project->type->label(),
            'city' => $project->city,
            'clientName' => $project->client->name,
            'targetDate' => $project->target_date->toDateString(),
            'status' => $project->status->value,
            'isLate' => $project->isLate(),
            'progress' => $project->progress(),
        ];
    }
}
