<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Commission extends Model
{
    protected $guarded = ['id'];

    /** Trois listes seulement. */
    public const STATUSES = [
        'previsionnel' => 'Prévisionnel',
        'a_regler' => 'À régler',
        'regle' => 'Réglée',
    ];

    protected function casts(): array
    {
        return [
            'base_ht' => 'decimal:2',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'due_at' => 'datetime',
            'invoice_uploaded_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }
}
