<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;

class ProspectController extends Controller
{
    public function index(Request $request)
    {
        $showLost = $request->boolean('perdus');
        $source = $request->query('source');

        $leads = Lead::visibleTo($request->user())
            ->when($showLost, fn ($q) => $q->where('status', Lead::LOST), fn ($q) => $q->inPipeline())
            ->when(! $showLost, fn ($q) => $q->where(fn ($w) => $w->where('status', '!=', 'signe')->orWhere('signed_at', '>=', now()->subDays(60))))
            ->when($source === 'leadeo', fn ($q) => $q->whereIn('source', ['site', 'ads', 'manuel']))
            ->when($source && $source !== 'leadeo', fn ($q) => $q->where('source', $source))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('client_name', 'like', '%'.$request->query('q').'%')->orWhere('city', 'like', '%'.$request->query('q').'%')->orWhere('reference', 'like', '%'.$request->query('q').'%')))
            ->with('partner', 'commission')
            ->orderByDesc('status_changed_at')
            ->get();

        return view('espace.prospects', [
            'columns' => $showLost ? ['perdu' => 'Perdus'] : Lead::PIPELINE,
            'leads' => $leads->groupBy('status'),
            'showLost' => $showLost,
            'source' => $source,
        ]);
    }
}
