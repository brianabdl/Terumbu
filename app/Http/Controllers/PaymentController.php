<?php

namespace App\Http\Controllers;

use App\Actions\Payments\RecordPayment;
use App\Actions\Payments\VoidPayment;
use App\Http\Requests\Payments\RecordPaymentRequest;
use App\Models\Instalment;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Recording and voiding payments (F06). Only owners and admins (D-017);
 * there is no way to edit or delete one.
 */
class PaymentController extends Controller
{
    public function store(RecordPaymentRequest $request, Team $currentTeam, Project $project, Instalment $instalment, RecordPayment $record): RedirectResponse
    {
        Gate::authorize('recordPayments', $project);

        $record->handle($instalment, $request->payment(), $request->file('proof'), $request->user());

        return $this->done('Pembayaran dicatat');
    }

    public function void(Request $request, Team $currentTeam, Project $project, Instalment $instalment, Payment $payment, VoidPayment $void): RedirectResponse
    {
        Gate::authorize('recordPayments', $project);

        $input = $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            ['reason.required' => 'Tulis alasan pembatalan. Klien membacanya di riwayat.'],
        );

        $void->handle($payment, $input['reason'], $request->user());

        return $this->done('Pembayaran dibatalkan');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
