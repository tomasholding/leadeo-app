<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['profile' => 'transmet', 'is_paid' => false];

    /** La rémunération n'est jamais envoyée hors de l'espace administrateur. */
    protected $hidden = ['is_paid', 'pay_rate'];

    protected function casts(): array
    {
        return ['is_paid' => 'boolean', 'pay_rate' => 'decimal:2'];
    }

    public function artisans(): BelongsToMany
    {
        return $this->belongsToMany(Artisan::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /** 18 % tant que son 1er chantier n'est pas signé chez cet artisan, 10 % ensuite. */
    public function hasSignedWith(int $artisanId, ?int $exceptLeadId = null): bool
    {
        return $this->leads()
            ->where('artisan_id', $artisanId)
            ->whereNotNull('signed_at')
            ->when($exceptLeadId, fn ($q) => $q->where('id', '!=', $exceptLeadId))
            ->exists();
    }
}
