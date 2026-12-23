<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadPayment extends Model
{
    protected $guarded = ['id'];

    public const TIMINGS = [
        'signature' => 'À la signature',
        'demarrage' => 'Au démarrage',
        'mi_chantier' => 'À mi-chantier',
        'reception' => 'À la réception',
    ];

    protected function casts(): array
    {
        return ['declared_at' => 'datetime', 'percent' => 'decimal:2'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function amountHt(): ?float
    {
        $total = $this->lead?->quote_amount_ht;

        return $total === null ? null : round((float) $total * (float) $this->percent / 100, 2);
    }
}
