<?php

namespace App\Http\Controllers\Leadeo;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CommissionController extends Controller
{
    public function index(Request $request)
    {
        $artisans = $this->visibleArtisans();
        $artisanId = $request->integer('artisan') ?: null;
        $year = $request->integer('annee') ?: now()->year;

        $base = Commission::with('lead', 'artisan')
            ->whereIn('artisan_id', $artisans->pluck('id'))
            ->when($artisanId, fn ($q) => $q->where('artisan_id', $artisanId));

        return view('leadeo.commissions', [
            'forecast' => (clone $base)->where('status', 'previsionnel')->latest()->get(),
            'due' => (clone $base)->where('status', 'a_regler')->orderBy('due_at')->get(),
            'archives' => (clone $base)->where('status', 'regle')->whereYear('paid_at', $year)->latest('paid_at')->get(),
            'artisans' => $artisans,
            'artisanId' => $artisanId,
            'year' => $year,
        ]);
    }

    /** Dépôt de la facture PDF éditée dans le logiciel comptable. */
    public function uploadInvoice(Request $request, Commission $commission): RedirectResponse
    {
        $this->authorizeArtisan($commission->artisan);
        $data = $request->validate([
            'invoice' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'invoice_number' => ['nullable', 'string', 'max:40'],
        ], [], ['invoice' => 'facture PDF']);

        $commission->update([
            'invoice_path' => $request->file('invoice')->store("factures/{$commission->artisan_id}", 'local'),
            'invoice_number' => $data['invoice_number'] ?? null,
            'invoice_uploaded_at' => now(),
        ]);
        $commission->lead->log('facture', 'Facture de commission déposée'.($commission->invoice_number ? " · n° {$commission->invoice_number}" : ''));

        return back()->with('ok', 'Facture déposée. L’artisan la voit dans son espace.');
    }

    public function markPaid(Request $request, Commission $commission): RedirectResponse
    {
        $this->authorizeArtisan($commission->artisan);
        abort_unless($commission->status === 'a_regler', 422);
        $commission->update(['status' => 'regle', 'paid_at' => now()]);
        $commission->lead->log('commission_reglee', 'Commission réglée · '.number_format((float) $commission->amount, 2, ',', ' ').' €');

        return back()->with('ok', 'Commission marquée réglée.');
    }

    public function invoicePdf(Commission $commission)
    {
        $user = auth()->user();
        abort_unless($user->isArtisan() ? $user->artisan_id === $commission->artisan_id : $user->canSeeArtisan($commission->artisan_id), 404);
        abort_unless($commission->invoice_path && Storage::disk('local')->exists($commission->invoice_path), 404);

        return Storage::disk('local')->response($commission->invoice_path, 'facture-commission-'.($commission->invoice_number ?: $commission->id).'.pdf');
    }
}
