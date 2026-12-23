<?php

namespace App\Services;

use App\Models\Artisan;
use App\Models\Lead;
use App\Models\LeadPayment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Toutes les étapes d'un dossier passent par ici :
 * chaque étape est datée dans l'historique et la commission est recalculée.
 */
class LeadWorkflow
{
    public function __construct(private CommissionService $commissions) {}

    /** Une demande arrive (formulaire du site, Ads, saisie LEADEO). */
    public function intake(array $data, ?Artisan $artisan, string $source = 'site', ?User $by = null): Lead
    {
        $lead = Lead::create(array_merge($data, [
            'artisan_id' => $artisan?->id,
            'source' => $source,
            'status' => 'a_verifier',
            'status_changed_at' => now(),
        ]));

        $from = Lead::SOURCES[$source] ?? $source;
        $lead->log('demande_recue', "Demande reçue · {$from}", [], $by);

        return $lead;
    }

    /** Les autres dossiers du même client chez le même artisan. */
    public function duplicates(Lead $lead): Collection
    {
        if (! $lead->artisan_id || (! $lead->client_phone && ! $lead->client_email)) {
            return collect();
        }
        $phone = $this->normalizePhone($lead->client_phone);

        return Lead::where('artisan_id', $lead->artisan_id)
            ->where('id', '!=', $lead->id)
            ->get()
            ->filter(fn (Lead $other) => ($lead->client_email && strcasecmp((string) $other->client_email, $lead->client_email) === 0)
                || ($phone && $this->normalizePhone($other->client_phone) === $phone))
            ->values();
    }

    public function callback(Lead $lead, User $by, ?string $note = null): void
    {
        $lead->update(['status' => 'a_rappeler', 'status_changed_at' => now()]);
        $lead->log('a_rappeler', 'Appel sans réponse · à rappeler'.($note ? " · {$note}" : ''), [], $by);
    }

    public function discard(Lead $lead, string $reason, User $by): void
    {
        $lead->update(['status' => 'ecarte', 'discard_reason' => $reason, 'status_changed_at' => now()]);
        $lead->log('ecarte', "Demande écartée · {$reason}", [], $by);
    }

    /** Vérifiée par LEADEO, la demande devient un prospect chez l'artisan. */
    public function transmit(Lead $lead, Artisan $artisan, string $category, User $by, ?string $note = null): void
    {
        if (! array_key_exists($category, Lead::CATEGORIES)) {
            throw new InvalidArgumentException('Catégorie inconnue.');
        }

        DB::transaction(function () use ($lead, $artisan, $category, $by, $note) {
            $lead->update([
                'artisan_id' => $artisan->id,
                'category' => $category,
                'commission_rate' => $this->rateFor($artisan, $category),
                'leadeo_note' => $note ?? $lead->leadeo_note,
                'verified_by' => $by->id,
                'transmitted_at' => now(),
                'status' => 'nouveau',
                'status_changed_at' => now(),
            ]);
            $lead->log('transmis', "Vérifiée par LEADEO et transmise à {$artisan->name} · ".Lead::CATEGORIES[$category].' ('.pct($lead->commission_rate).')', [], $by);
        });
    }

    /** L'artisan (ou LEADEO) ajoute un chantier directement. */
    public function addChantier(array $data, Artisan $artisan, string $source, string $status, User $by): Lead
    {
        $category = match ($source) {
            'recommandation', 'travaux_sup' => 'suivant',
            'partenaire' => isset($data['partner_id']) && \App\Models\Partner::find($data['partner_id'])?->hasSignedWith($artisan->id) ? 'suivant' : 'premier_partenaire',
            'artisan' => 'hors_commission',
            default => 'nouveau_client',
        };

        $lead = Lead::create(array_merge($data, [
            'artisan_id' => $artisan->id,
            'source' => $source,
            'category' => $category,
            'commission_rate' => $this->rateFor($artisan, $category),
            'status' => $status,
            'transmitted_at' => now(),
            'status_changed_at' => now(),
        ]));
        $lead->log('chantier_ajoute', 'Chantier ajouté par '.$by->name.' · '.(Lead::SOURCES[$source] ?? $source), [], $by);
        $this->commissions->sync($lead);

        return $lead;
    }

    public function changeStatus(Lead $lead, string $status, User $by, ?string $reason = null): void
    {
        $allowed = array_merge(array_keys(Lead::PIPELINE), [Lead::LOST]);
        if (! in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Statut inconnu.');
        }
        if ($status === $lead->status) {
            return;
        }

        $changes = ['status' => $status, 'status_changed_at' => now()];
        if ($status === 'signe' && ! $lead->signed_at) {
            $changes['signed_at'] = now();
        }
        if ($status === Lead::LOST) {
            $changes['lost_reason'] = $reason;
        }
        $lead->update($changes);

        $text = 'Statut : '.Lead::statusLabel($status).($reason ? " · {$reason}" : '');
        $lead->log('statut', $text, ['status' => $status], $by);
        $this->commissions->sync($lead);
    }

    /**
     * Dépôt du devis : PDF, total HT et échéancier.
     *
     * @param  array<int, array{label:string, percent:float|int|string, timing:string}>  $schedule
     */
    public function saveQuote(Lead $lead, float $amountHt, ?UploadedFile $pdf, array $schedule, User $by): void
    {
        $total = array_sum(array_map(fn ($p) => (float) $p['percent'], $schedule));
        if ($schedule && abs($total - 100) > 0.01) {
            throw new InvalidArgumentException('Le total des paiements doit faire 100 %.');
        }

        DB::transaction(function () use ($lead, $amountHt, $pdf, $schedule, $by) {
            $changes = ['quote_amount_ht' => $amountHt];
            if ($pdf) {
                $changes['quote_path'] = $pdf->store("devis/{$lead->id}", 'local');
            }
            if (! $lead->quote_sent_at) {
                $changes['quote_sent_at'] = now();
            }
            if (in_array($lead->status, ['nouveau', 'contacte', 'visite', 'devis_a_faire'], true)) {
                $changes['status'] = 'devis_envoye';
                $changes['status_changed_at'] = now();
            }
            $lead->update($changes);

            // L'échéancier n'est remplacé que tant qu'aucun virement n'est déclaré.
            if ($schedule && ! $lead->payments()->whereNotNull('declared_at')->exists()) {
                $lead->payments()->delete();
                foreach (array_values($schedule) as $i => $p) {
                    $lead->payments()->create([
                        'position' => $i + 1,
                        'label' => $p['label'],
                        'percent' => $p['percent'],
                        'timing' => $p['timing'],
                    ]);
                }
            }

            $amount = number_format($amountHt, 2, ',', ' ');
            $lead->log('devis', "Devis déposé · {$amount} € HT".($pdf ? ' · PDF joint' : '').($schedule ? ' · '.count($schedule).' paiement(s)' : ''), [], $by);
        });

        $this->commissions->sync($lead->fresh());
    }

    /** Le client indique avoir fait son virement : cela suffit. */
    public function declarePayment(LeadPayment $payment, User $by): void
    {
        if ($payment->declared_at) {
            return;
        }
        $payment->update(['declared_at' => now(), 'declared_by' => $by->id]);
        $lead = $payment->lead;
        $lead->log('paiement', "Virement indiqué · {$payment->label} ({$payment->percent} %)", [], $by);
        $this->commissions->sync($lead->fresh());
    }

    public function rateFor(Artisan $artisan, string $category): float
    {
        return match ($category) {
            'nouveau_client', 'premier_partenaire' => (float) $artisan->rate_new,
            'suivant' => (float) $artisan->rate_followup,
            default => 0.0,
        };
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '33')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits ?: null;
    }
}
