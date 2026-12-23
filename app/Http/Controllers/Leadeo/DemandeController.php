<?php

namespace App\Http\Controllers\Leadeo;

use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\Lead;
use App\Models\Partner;
use App\Services\LeadWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DemandeController extends Controller
{
    public function __construct(private LeadWorkflow $workflow) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('vue', 'a_verifier');
        $artisanId = $request->integer('artisan') ?: null;

        $query = Lead::visibleTo($user)->with('artisan', 'partner')
            ->when($artisanId, fn ($q) => $q->where('artisan_id', $artisanId));

        $leads = match ($tab) {
            'transmises' => (clone $query)->whereNotNull('transmitted_at')->latest('transmitted_at')->limit(50)->get(),
            'ecartees' => (clone $query)->where('status', 'ecarte')->latest()->limit(50)->get(),
            default => (clone $query)->toVerify()->orderBy('created_at')->get(),
        };

        $current = $request->filled('id')
            ? Lead::visibleTo($user)->findOrFail($request->integer('id'))
            : $leads->first();

        if ($current) {
            $this->authorizeLead($current);
            $current->load('events.user', 'artisan', 'partner');
        }

        return view('leadeo.demandes', [
            'tab' => $tab,
            'leads' => $leads,
            'current' => $current,
            'counts' => [
                'a_verifier' => Lead::visibleTo($user)->toVerify()->count(),
            ],
            'duplicates' => $current ? $this->workflow->duplicates($current) : collect(),
            'artisans' => $this->visibleArtisans(),
            'partners' => Partner::orderBy('name')->get(),
            'artisanId' => $artisanId,
        ]);
    }

    /** Saisie d'une demande à la main (appel, salon, recommandation...). */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $artisan = isset($data['artisan_id']) ? Artisan::find($data['artisan_id']) : null;
        if ($artisan) {
            $this->authorizeArtisan($artisan);
        }
        $source = $data['source'];
        unset($data['source']);

        $lead = $this->workflow->intake($data, $artisan, $source, $request->user());

        return redirect()->route('leadeo.demandes.index', ['id' => $lead->id])->with('ok', 'Demande ajoutée.');
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);
        $data = $this->validated($request, false);
        unset($data['source']);
        $lead->update($data);
        $lead->log('brief', 'Brief complété par '.$request->user()->name);

        return back()->with('ok', 'Demande mise à jour.');
    }

    public function transmit(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);
        abort_if($lead->isTransmitted(), 422, 'Déjà transmise.');

        $data = $request->validate([
            'artisan_id' => ['required', 'exists:artisans,id'],
            'category' => ['required', Rule::in(array_keys(Lead::CATEGORIES))],
            'leadeo_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $artisan = Artisan::findOrFail($data['artisan_id']);
        $this->authorizeArtisan($artisan);

        $this->workflow->transmit($lead, $artisan, $data['category'], $request->user(), $data['leadeo_note'] ?? null);

        return redirect()->route('leadeo.demandes.index')->with('ok', "{$lead->client_name} est transmis à {$artisan->name}.");
    }

    public function callback(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);
        $this->workflow->callback($lead, $request->user(), $request->string('note')->limit(200)->toString() ?: null);

        return back()->with('ok', 'Noté : à rappeler.');
    }

    public function discard(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeLead($lead);
        $data = $request->validate(['reason' => ['required', Rule::in(Lead::DISCARD_REASONS)]]);
        $this->workflow->discard($lead, $data['reason'], $request->user());

        return redirect()->route('leadeo.demandes.index')->with('ok', 'Demande écartée.');
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'client_name' => ['required', 'string', 'max:120'],
            'client_phone' => ['nullable', 'string', 'max:30'],
            'client_email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:200'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:80'],
            'property_type' => ['nullable', 'string', 'max:80'],
            'project_type' => ['nullable', 'string', 'max:160'],
            'budget' => ['nullable', 'string', 'max:60'],
            'desired_start' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:5000'],
            'estimated_amount' => ['nullable', 'integer', 'min:0'],
            'leadeo_note' => ['nullable', 'string', 'max:2000'],
            'artisan_id' => [$creating ? 'nullable' : 'prohibited', 'exists:artisans,id'],
            'partner_id' => ['nullable', 'exists:partners,id'],
            'source' => [$creating ? 'required' : 'nullable', Rule::in(['site', 'ads', 'partenaire', 'manuel'])],
        ]);
    }
}
