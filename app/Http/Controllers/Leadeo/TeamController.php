<?php

namespace App\Http\Controllers\Leadeo;

use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function index()
    {
        return view('leadeo.equipe', [
            'staff' => User::whereIn('role', ['admin', 'commercial'])->with('assignedArtisans')->orderBy('name')->get(),
            'artisanUsers' => User::where('role', 'artisan')->with('artisan')->orderBy('name')->get(),
            'artisans' => Artisan::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'commercial'])],
            'artisans' => ['nullable', 'array'],
            'artisans.*' => ['integer', 'exists:artisans,id'],
        ]);
        $password = Str::password(12, symbols: false);
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'password' => $password,
        ]);
        $user->assignedArtisans()->sync($data['artisans'] ?? []);

        return back()->with('ok', "Compte créé pour {$user->email}. Mot de passe provisoire : {$password}");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isArtisan(), 404);
        $data = $request->validate([
            'role' => ['required', Rule::in(['admin', 'commercial'])],
            'active' => ['nullable', 'boolean'],
            'artisans' => ['nullable', 'array'],
            'artisans.*' => ['integer', 'exists:artisans,id'],
        ]);
        // On ne se retire pas soi-même ses droits d'administrateur.
        if ($user->is($request->user())) {
            $data['role'] = 'admin';
            $data['active'] = true;
        }
        $user->update(['role' => $data['role'], 'active' => $request->has('active') ? $request->boolean('active') : $user->active]);
        $user->assignedArtisans()->sync($data['artisans'] ?? []);

        return back()->with('ok', "Accès de {$user->name} enregistrés.");
    }
}
