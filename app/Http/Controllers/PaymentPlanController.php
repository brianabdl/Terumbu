<?php

namespace App\Http\Controllers;

use App\Actions\Payments\CancelInstalment;
use App\Actions\Payments\SavePaymentPlan;
use App\Enums\InstalmentKind;
use App\Enums\StageKind;
use App\Http\Requests\Payments\SavePaymentPlanRequest;
use App\Models\Instalment;
use App\Models\Project;
use App\Models\Stage;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * *Rencana pembayaran* (F06): the instalments of a project, tied to the
 * project start or to a stage the client approves. Only owners and admins
 * edit it (D-017).
 */
class PaymentPlanController extends Controller
{
    public function edit(Team $currentTeam, Project $project): Response
    {
        Gate::authorize('managePayments', $project);

        $planned = $project->instalments()
            ->where('kind', InstalmentKind::Planned)
            ->whereNull('cancelled_at')
            ->get();

        return Inertia::render('projects/payment-plan', [
            'project' => ['id' => $project->id, 'title' => $project->title, 'value' => $project->value],
            'instalments' => $planned->map(fn (Instalment $instalment) => [
                'id' => $instalment->id,
                'label' => $instalment->label,
                'amount' => $instalment->amount,
                'stageId' => $instalment->stage_id,
                'termDays' => $instalment->term_days,
                'locked' => $instalment->due_recorded_at !== null,
            ])->values(),
            'stages' => $project->stages->map(fn (Stage $stage) => [
                'id' => $stage->id,
                'name' => $stage->name,
                'position' => $stage->position,
                'status' => $stage->status->value,
                'unrecordable' => $stage->status->value === 'completed' && ! $stage->requires_approval,
            ])->values(),
            'suggestion' => $planned->isEmpty() ? $this->suggestion($project) : null,
            'defaultTermDays' => Instalment::DEFAULT_TERM_DAYS,
            'maxTermDays' => Instalment::MAX_TERM_DAYS,
            'maxInstalments' => SavePaymentPlanRequest::MAX_INSTALMENTS,
        ]);
    }

    public function update(SavePaymentPlanRequest $request, Team $currentTeam, Project $project, SavePaymentPlan $save): RedirectResponse
    {
        Gate::authorize('managePayments', $project);

        $save->handle($project, $request->instalments(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rencana pembayaran disimpan.']);

        return to_route('projects.show', ['current_team' => $currentTeam->slug, 'project' => $project->id]);
    }

    public function cancel(Request $request, Team $currentTeam, Project $project, Instalment $instalment, CancelInstalment $cancel): RedirectResponse
    {
        Gate::authorize('managePayments', $project);

        $input = $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            ['reason.required' => 'Tulis alasannya. Klien akan membacanya di riwayat proyek.'],
        );

        $cancel->handle($instalment, $input['reason'], $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Termin dibatalkan. Seimbangkan rencana pembayaran.']);

        return back();
    }

    /**
     * The suggested 30/20/30/20 plan mapped to this project's stages
     * (PAY-016): down payment at the start, design approval, the first
     * construction stage and handover.
     *
     * @return array<int, array{label: string, percent: int, stageId: int|null}>
     */
    private function suggestion(Project $project): array
    {
        $stages = $project->stages;
        $gated = $stages->where('requires_approval', true);

        return [
            ['label' => 'Uang muka', 'percent' => 30, 'stageId' => null],
            ['label' => 'Persetujuan desain', 'percent' => 20, 'stageId' => $gated->where('kind', StageKind::Design)->last()?->id],
            ['label' => 'Struktur selesai', 'percent' => 30, 'stageId' => $gated->where('kind', StageKind::Construction)->first()?->id],
            ['label' => 'Serah terima', 'percent' => 20, 'stageId' => $gated->last()?->id],
        ];
    }
}
