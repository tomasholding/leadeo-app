<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Lead;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $artisan = $user->artisan;
        $leads = Lead::visibleTo($user)->with('partner')->get();
        $period = $request->query('periode', 'debut');

        // Chiffre d'affaires signé, par mois
        $signed = $leads->whereNotNull('signed_at')->where('status', '!=', Lead::LOST);
        $from = match ($period) {
            'mois' => now()->startOfMonth(),
            '12mois' => now()->subMonths(11)->startOfMonth(),
            default => $signed->min('signed_at')?->copy()->startOfMonth() ?? now()->startOfMonth(),
        };
        $months = [];
        for ($m = $from->copy(); $m <= now(); $m->addMonth()) {
            $months[$m->format('Y-m')] = ['label' => $m->translatedFormat('M y'), 'value' => 0.0];
        }
        foreach ($signed as $lead) {
            $k = $lead->signed_at->format('Y-m');
            if (isset($months[$k])) {
                $months[$k]['value'] += (float) $lead->quote_amount_ht;
            }
        }

        // À faire aujourd'hui : les plus en retard d'abord
        $todo = $leads->filter(fn ($l) => match ($l->status) {
            'nouveau' => true,
            'contacte', 'visite' => $l->daysInStatus() >= 3,
            'devis_a_faire' => $l->daysInStatus() >= 2,
            'devis_envoye' => $l->daysInStatus() >= 7,
            default => false,
        })->sortByDesc(fn ($l) => $l->daysInStatus())->take(3);

        $commissions = Commission::where('artisan_id', $artisan->id)->with('lead')->get();

        return view('espace.accueil', [
            'artisan' => $artisan,
            'todo' => $todo,
            'counts' => [
                'a_chiffrer' => $leads->whereIn('status', ['visite', 'devis_a_faire'])->count(),
                'nouveaux' => $leads->where('status', 'nouveau')->count(),
                'devis' => $leads->where('status', 'devis_envoye')->count(),
                'signes' => $signed->filter(fn ($l) => $l->signed_at->isCurrentMonth())->count(),
            ],
            'toQuote' => $leads->whereIn('status', ['visite', 'devis_a_faire'])->sortBy('status_changed_at')->take(5),
            'months' => $months,
            'period' => $period,
            'totalSigned' => array_sum(array_column($months, 'value')),
            'dueCommissions' => $commissions->where('status', 'a_regler'),
            'forecastCommissions' => $commissions->where('status', 'previsionnel'),
            'paidYear' => (float) $commissions->where('status', 'regle')->filter(fn ($c) => $c->paid_at?->year === now()->year)->sum('amount'),
        ]);
    }
}
