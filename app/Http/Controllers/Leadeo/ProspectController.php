<?php

namespace App\Http\Controllers\Leadeo;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;

class ProspectController extends Controller
{
    public function index(Request $request)
    {
        $artisanId = $request->integer('artisan') ?: null;
        $showLost = $request->boolean('perdus');

        $leads = Lead::visibleTo($request->user())
            ->whereNotNull('transmitted_at')
            ->when($artisanId, fn ($q) => $q->where('artisan_id', $artisanId))
            ->when($showLost, fn ($q) => $q->where('status', Lead::LOST), fn ($q) => $q->inPipeline())
            ->when(! $showLost, fn ($q) => $q->where(fn ($w) => $w->where('status', '!=', 'signe')->orWhere('signed_at', '>=', now()->subDays(60))))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('client_name', 'like', '%'.$request->query('q').'%')->orWhere('city', 'like', '%'.$request->query('q').'%')->orWhere('reference', 'like', '%'.$request->query('q').'%')))
            ->with('artisan', 'partner', 'commission')
            ->orderByDesc('status_changed_at')
            ->get();

        return view('leadeo.prospects', [
            'columns' => $showLost ? ['perdu' => 'Perdus'] : Lead::PIPELINE,
            'leads' => $leads->groupBy('status'),
            'artisans' => $this->visibleArtisans(),
            'artisanId' => $artisanId,
            'showLost' => $showLost,
        ]);
    }
}
