<?php

namespace App\Http\Controllers\Leadeo;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartnerController extends Controller
{
    public function index(Request $request)
    {
        $artisans = $this->visibleArtisans();
        $partners = Partner::with('artisans')->orderBy('name')->get()
            ->filter(fn ($p) => $request->user()->isAdmin() || $p->artisans->pluck('id')->intersect($artisans->pluck('id'))->isNotEmpty());

        $stats = $partners->mapWithKeys(fn ($p) => [$p->id => [
            'sent' => Lead::where('partner_id', $p->id)->count(),
            'signed' => Lead::where('partner_id', $p->id)->whereNotNull('signed_at')->count(),
            'amount' => (float) Lead::where('partner_id', $p->id)->whereNotNull('signed_at')->sum('quote_amount_ht'),
        ]]);

        return view('leadeo.partenaires', compact('partners', 'stats', 'artisans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $partner = Partner::create($this->payFields($request, $data));
        $partner->artisans()->sync($this->allowedArtisans($data['artisans'] ?? []));

        return back()->with('ok', "Partenaire {$partner->name} ajouté.");
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $data = $this->validated($request);
        $partner->update($this->payFields($request, $data, $partner));
        $partner->artisans()->sync($this->allowedArtisans($data['artisans'] ?? []));

        return back()->with('ok', 'Partenaire enregistré.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'type' => ['nullable', 'string', 'max:60'],
            'profile' => ['required', Rule::in(['transmet', 'pilote'])],
            'is_paid' => ['nullable', 'boolean'],
            'pay_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'artisans' => ['nullable', 'array'],
            'artisans.*' => ['integer', 'exists:artisans,id'],
        ]);
    }

    /** Seul l'administrateur règle la rémunération des partenaires. */
    private function payFields(Request $request, array $data, ?Partner $partner = null): array
    {
        unset($data['artisans']);
        if (! $request->user()->isAdmin()) {
            unset($data['is_paid'], $data['pay_rate']);

            return $data;
        }
        $data['is_paid'] = $request->boolean('is_paid');
        $data['pay_rate'] = $data['is_paid'] ? ($data['pay_rate'] ?? null) : null;

        return $data;
    }

    private function allowedArtisans(array $ids): array
    {
        $visible = auth()->user()->visibleArtisanIds();

        return $visible === null ? $ids : array_values(array_intersect(array_map('intval', $ids), $visible));
    }
}
