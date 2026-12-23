<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\LeadWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChantierController extends Controller
{
    public function create(Request $request)
    {
        $artisan = $request->user()->artisan;

        return view('espace.chantier', [
            'partners' => $artisan->partners()->orderBy('name')->get(),
            // Les clients apportés par LEADEO : base des recommandations et travaux supplémentaires à 10 %
            'leadeoClients' => Lead::where('artisan_id', $artisan->id)->whereNotNull('signed_at')
                ->whereIn('category', ['nouveau_client', 'premier_partenaire', 'suivant'])->orderBy('client_name')->get(),
        ]);
    }

    public function store(Request $request, LeadWorkflow $workflow): RedirectResponse
    {
        $artisan = $request->user()->artisan;
        $data = $request->validate([
            'source' => ['required', Rule::in(['partenaire', 'recommandation', 'travaux_sup', 'artisan'])],
            'parent_lead_id' => ['nullable', 'required_if:source,recommandation,travaux_sup', Rule::exists('leads', 'id')->where('artisan_id', $artisan->id)],
            'partner_id' => ['nullable', 'required_if:source,partenaire', Rule::exists('artisan_partner', 'partner_id')->where('artisan_id', $artisan->id)],
            'client_name' => ['required', 'string', 'max:120'],
            'client_phone' => ['nullable', 'string', 'max:30'],
            'client_email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:200'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:80'],
            'property_type' => ['nullable', 'string', 'max:80'],
            'project_type' => ['required', 'string', 'max:160'],
            'budget' => ['nullable', 'string', 'max:60'],
            'desired_start' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:5000'],
            'estimated_amount' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['nouveau', 'contacte', 'visite', 'devis_a_faire'])],
        ], [
            'parent_lead_id.required_if' => 'Choisissez le client LEADEO qui recommande ou qui demande ces travaux.',
            'partner_id.required_if' => 'Choisissez le partenaire.',
        ]);

        $source = $data['source'];
        $status = $data['status'];
        unset($data['source'], $data['status']);
        if (in_array($source, ['recommandation', 'travaux_sup'], true)) {
            unset($data['partner_id']);
        } else {
            unset($data['parent_lead_id']);
        }

        $lead = $workflow->addChantier($data, $artisan, $source, $status, $request->user());

        return redirect()->route('dossier.show', $lead)->with('ok', 'Chantier ajouté. LEADEO en est informé.');
    }
}
