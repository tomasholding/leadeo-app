<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadPayment;
use App\Services\LeadWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class DossierController extends Controller
{
    public function __construct(private LeadWorkflow $workflow) {}

    public function show(Lead $lead)
    {
        $this->authorizeLead($lead);
        $lead->load(['artisan', 'partner', 'events.user', 'payments', 'commission', 'verifier']);

        return view('dossier.show', [
            'lead' => $lead,
            'duplicates' => auth()->user()->isStaff() ? $this->workflow->duplicates($lead) : collect(),
        ]);
    }

    public function status(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);
        abort_unless($lead->isTransmitted(), 422);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_merge(array_keys(Lead::PIPELINE), [Lead::LOST]))],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $this->workflow->changeStatus($lead, $data['status'], $request->user(), $data['reason'] ?? null);

        return back()->with('ok', 'Statut mis à jour : '.Lead::statusLabel($data['status']).'.');
    }

    public function quote(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);
        abort_unless($lead->isTransmitted(), 422);

        $data = $request->validate([
            'amount_ht' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'pdf' => [$lead->quote_path ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:20480'],
            'payments' => ['nullable', 'array', 'max:4'],
            'payments.*.label' => ['required_with:payments', 'string', 'max:60'],
            'payments.*.percent' => ['required_with:payments', 'numeric', 'min:1', 'max:100'],
            'payments.*.timing' => ['required_with:payments', Rule::in(array_keys(LeadPayment::TIMINGS))],
        ], [], ['amount_ht' => 'montant HT', 'pdf' => 'PDF du devis']);

        try {
            $this->workflow->saveQuote($lead, (float) $data['amount_ht'], $request->file('pdf'), array_values($data['payments'] ?? []), $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['payments' => $e->getMessage()]);
        }

        return back()->with('ok', 'Devis enregistré.');
    }

    public function quotePdf(Lead $lead)
    {
        $this->authorizeLead($lead);
        abort_unless($lead->quote_path && Storage::disk('local')->exists($lead->quote_path), 404);

        return Storage::disk('local')->response($lead->quote_path, "devis-{$lead->reference}.pdf");
    }

    /** Dans cette première étape, LEADEO ou l'artisan peut indiquer le virement à la place du client. */
    public function declarePayment(Request $request, Lead $lead, LeadPayment $payment): RedirectResponse
    {
        $this->authorizeLead($lead);
        abort_unless($payment->lead_id === $lead->id, 404);
        $this->workflow->declarePayment($payment, $request->user());

        return back()->with('ok', 'Virement indiqué : '.$payment->label.'.');
    }

    public function note(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $lead->log('note', 'Note · '.$data['note']);

        return back()->with('ok', 'Note ajoutée à l’historique.');
    }
}
