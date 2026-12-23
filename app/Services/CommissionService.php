<?php

namespace App\Services;

use App\Models\Commission;
use App\Models\Lead;

/**
 * Prévisionnel : devis envoyé, ou signé sans 1er acompte.
 * À régler : signé et 1er acompte indiqué par le client.
 * Réglée : marquée payée par LEADEO (archives). Une commission réglée n'est plus recalculée.
 */
class CommissionService
{
    public function sync(Lead $lead): ?Commission
    {
        $commission = $lead->commission()->first();

        if ($commission?->status === 'regle') {
            return $commission;
        }

        $rate = (float) ($lead->commission_rate ?? 0);
        $base = $lead->quote_amount_ht !== null ? (float) $lead->quote_amount_ht : null;

        if (! $lead->artisan_id || $rate <= 0 || $base === null || $lead->status === Lead::LOST) {
            $commission?->delete();

            return null;
        }

        $firstPaid = $lead->payments()->orderBy('position')->first()?->declared_at;
        $due = $lead->isSigned() && $firstPaid !== null;

        $attributes = [
            'artisan_id' => $lead->artisan_id,
            'base_ht' => $base,
            'rate' => $rate,
            'amount' => round($base * $rate / 100, 2),
            'status' => $due ? 'a_regler' : 'previsionnel',
            'due_at' => $due ? $firstPaid : null,
        ];

        return Commission::updateOrCreate(['lead_id' => $lead->id], $attributes);
    }
}
