<?php

namespace App\Http\Controllers\Leadeo;

use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\Commission;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ArtisanController extends Controller
{
    public function index()
    {
        $artisans = $this->visibleArtisans()->load('team');
        $stats = $artisans->mapWithKeys(fn ($a) => [$a->id => [
            'open' => Lead::where('artisan_id', $a->id)->inPipeline()->where('status', '!=', 'signe')->count(),
            'signed' => (float) Lead::where('artisan_id', $a->id)->whereYear('signed_at', now()->year)->sum('quote_amount_ht'),
            'due' => (float) Commission::where('artisan_id', $a->id)->where('status', 'a_regler')->sum('amount'),
        ]]);

        return view('leadeo.artisans.index', compact('artisans', 'stats'));
    }

    public function create()
    {
        return view('leadeo.artisans.form', [
            'artisan' => new Artisan(['rate_new' => 18, 'rate_followup' => 10, 'status' => 'lancement', 'decennale_status' => 'pas_encore']),
            'staff' => User::whereIn('role', ['admin', 'commercial'])->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $artisan = DB::transaction(function () use ($request, $data) {
            $artisan = Artisan::create($this->withFiles($request, $data, null));
            $artisan->team()->sync($request->input('team', []));

            return $artisan;
        });

        return redirect()->route('leadeo.artisans.show', $artisan)->with('ok', "Espace {$artisan->name} créé.");
    }

    public function show(Artisan $artisan)
    {
        $this->authorizeArtisan($artisan);
        $artisan->load('team', 'users');

        $leads = Lead::where('artisan_id', $artisan->id)->whereNotNull('transmitted_at')->get();

        return view('leadeo.artisans.show', [
            'artisan' => $artisan,
            'pipeline' => collect(Lead::PIPELINE)->map(fn ($label, $key) => $leads->where('status', $key)->count()),
            'stuck' => $leads->whereIn('status', ['nouveau', 'contacte', 'visite', 'devis_a_faire', 'devis_envoye'])
                ->filter(fn ($l) => $l->daysInStatus() >= 3)->sortBy('status_changed_at')->take(6),
            'commissions' => Commission::where('artisan_id', $artisan->id)->with('lead')->latest()->limit(8)->get(),
            'signedYear' => (float) $leads->filter(fn ($l) => $l->signed_at?->year === now()->year)->sum('quote_amount_ht'),
            'openCount' => $leads->whereIn('status', ['nouveau', 'contacte', 'visite', 'devis_a_faire', 'devis_envoye'])->count(),
            'dueAmount' => (float) Commission::where('artisan_id', $artisan->id)->where('status', 'a_regler')->sum('amount'),
        ]);
    }

    public function edit(Artisan $artisan)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        return view('leadeo.artisans.form', [
            'artisan' => $artisan->load('team'),
            'staff' => User::whereIn('role', ['admin', 'commercial'])->where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Artisan $artisan): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $this->validated($request);
        $artisan->update($this->withFiles($request, $data, $artisan));
        $artisan->team()->sync($request->input('team', []));

        return redirect()->route('leadeo.artisans.show', $artisan)->with('ok', 'Fiche artisan enregistrée.');
    }

    public function launch(Request $request, Artisan $artisan): RedirectResponse
    {
        $this->authorizeArtisan($artisan);
        $steps = array_values(array_intersect(array_keys(Artisan::LAUNCH_STEPS), (array) $request->input('steps', [])));
        $artisan->update(['launch_steps' => $steps]);

        return back()->with('ok', 'Lancement mis à jour.');
    }

    /** Crée le compte de connexion du dirigeant de l'artisan. */
    public function createAccess(Request $request, Artisan $artisan): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
        ]);
        $password = Str::password(12, symbols: false);
        User::create($data + ['password' => $password, 'role' => 'artisan', 'artisan_id' => $artisan->id]);
        $steps = array_unique(array_merge($artisan->launch_steps ?? [], ['espace']));
        $artisan->update(['launch_steps' => $steps]);

        return back()->with('ok', "Accès créé pour {$data['email']}. Mot de passe provisoire : {$password} (à transmettre à l’artisan, il pourra le changer dans Mon compte).");
    }

    /** Change l'e-mail de connexion d'un compte artisan, ou le désactive. */
    public function updateAccess(Request $request, Artisan $artisan, User $user): RedirectResponse
    {
        $this->ensureArtisanUser($artisan, $user);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'active' => ['nullable', 'boolean'],
        ]);
        $user->update(['name' => $data['name'], 'email' => $data['email'], 'active' => $request->boolean('active')]);

        return back()->with('ok', "Compte mis à jour : {$user->email}".($user->active ? '' : ' (désactivé)').'.');
    }

    /** Donne un nouveau mot de passe provisoire, affiché une seule fois. */
    public function resetAccess(Artisan $artisan, User $user): RedirectResponse
    {
        $this->ensureArtisanUser($artisan, $user);
        $password = Str::password(12, symbols: false);
        $user->update(['password' => $password]);

        return back()->with('ok', "Nouveau mot de passe provisoire pour {$user->email} : {$password} (à transmettre à l’artisan, il pourra le changer dans Mon compte).");
    }

    private function ensureArtisanUser(Artisan $artisan, User $user): void
    {
        abort_unless($user->role === 'artisan' && $user->artisan_id === $artisan->id, 404);
    }

    public function document(Artisan $artisan, string $type)
    {
        $this->authorizeArtisan($artisan);
        $path = match ($type) {
            'contrat' => $artisan->contract_path,
            'decennale' => $artisan->decennale_path,
            default => null,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'trades' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'zone' => ['nullable', 'string', 'max:120'],
            'siret' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:200'],
            'director_name' => ['nullable', 'string', 'max:120'],
            'director_email' => ['nullable', 'email', 'max:120'],
            'director_phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(array_keys(Artisan::STATUSES))],
            'rate_new' => ['required', 'numeric', 'min:0', 'max:100'],
            'rate_followup' => ['required', 'numeric', 'min:0', 'max:100'],
            'ads_budget' => ['nullable', 'integer', 'min:0'],
            'contract_signed_at' => ['nullable', 'date'],
            'shooting_at' => ['nullable', 'date'],
            'decennale_status' => ['required', Rule::in(array_keys(Artisan::DECENNALE))],
            'decennale_insurer' => ['nullable', 'string', 'max:120'],
            'decennale_until' => ['nullable', 'date'],
            'contract' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'decennale' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'logo' => ['nullable', 'image', 'max:4096'],
            'team' => ['nullable', 'array'],
            'team.*' => ['integer', 'exists:users,id'],
        ]);
    }

    private function withFiles(Request $request, array $data, ?Artisan $artisan): array
    {
        unset($data['contract'], $data['decennale'], $data['logo'], $data['team']);
        if ($request->hasFile('contract')) {
            $data['contract_path'] = $request->file('contract')->store('artisans/contrats', 'local');
        }
        if ($request->hasFile('decennale')) {
            $data['decennale_path'] = $request->file('decennale')->store('artisans/decennales', 'local');
            $data['decennale_status'] = 'fournie';
        }
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        return $data;
    }
}
