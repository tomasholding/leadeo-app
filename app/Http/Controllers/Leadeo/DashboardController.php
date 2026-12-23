<?php

namespace App\Http\Controllers\Leadeo;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Lead;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $artisans = $this->visibleArtisans();
        $ids = $artisans->pluck('id');

        $toVerify = Lead::visibleTo($user)->toVerify()->with('artisan')->latest()->get();
        $commissions = Commission::whereIn('artisan_id', $ids)->get();

        // Prospects qui bloquent : plus de 3 jours au même stade avant signature.
        $stuck = Lead::visibleTo($user)
            ->whereIn('status', ['nouveau', 'contacte', 'visite', 'devis_a_faire', 'devis_envoye'])
            ->where('status_changed_at', '<', now()->subDays(3))
            ->with('artisan')->orderBy('status_changed_at')->limit(6)->get();

        $signedYear = Lead::visibleTo($user)->whereYear('signed_at', now()->year)->sum('quote_amount_ht');

        $perArtisan = $artisans->map(fn ($a) => [
            'artisan' => $a,
            'open' => Lead::where('artisan_id', $a->id)->inPipeline()->where('status', '!=', 'signe')->count(),
            'quotes' => Lead::where('artisan_id', $a->id)->where('status', 'devis_envoye')->count(),
            'signed' => (float) Lead::where('artisan_id', $a->id)->whereYear('signed_at', now()->year)->sum('quote_amount_ht'),
            'due' => (float) $commissions->where('artisan_id', $a->id)->where('status', 'a_regler')->sum('amount'),
            'paid' => (float) $commissions->where('artisan_id', $a->id)->where('status', 'regle')->filter(fn ($c) => $c->paid_at?->year === now()->year)->sum('amount'),
        ]);

        return view('leadeo.dashboard', [
            'toVerify' => $toVerify,
            'stuck' => $stuck,
            'signedYear' => (float) $signedYear,
            'due' => $commissions->where('status', 'a_regler'),
            'forecast' => (float) $commissions->where('status', 'previsionnel')->sum('amount'),
            'perArtisan' => $perArtisan,
        ]);
    }
}
