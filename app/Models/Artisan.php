<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Artisan extends Model
{
    protected $guarded = ['id', 'form_key'];

    /** Valeurs par défaut du contrat. */
    protected $attributes = [
        'rate_new' => 18,
        'rate_followup' => 10,
        'status' => 'lancement',
        'decennale_status' => 'pas_encore',
    ];

    public const STATUSES = [
        'discussion' => 'En discussion',
        'lancement' => 'En lancement',
        'actif' => 'Actif',
        'pause' => 'En pause',
    ];

    public const LAUNCH_STEPS = [
        'contrat' => 'Contrat signé',
        'shooting' => 'Shooting photo et vidéo',
        'site' => 'Site et formulaire',
        'google' => 'Fiche Google',
        'ads' => 'Google Ads',
        'espace' => 'Espace artisan ouvert',
    ];

    public const DECENNALE = [
        'fournie' => 'Attestation fournie',
        'pas_encore' => 'Pas encore',
        'sans' => 'Sans décennale',
    ];

    protected function casts(): array
    {
        return [
            'launch_steps' => 'array',
            'contract_signed_at' => 'date',
            'decennale_until' => 'date',
            'shooting_at' => 'date',
            'rate_new' => 'decimal:2',
            'rate_followup' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Artisan $artisan) {
            $artisan->form_key ??= Str::random(32);
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Commerciaux LEADEO rattachés. */
    public function team(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }

    public function launchDone(): int
    {
        return count(array_intersect(array_keys(self::LAUNCH_STEPS), $this->launch_steps ?? []));
    }

    public function nextLaunchStep(): ?string
    {
        foreach (self::LAUNCH_STEPS as $key => $label) {
            if (! in_array($key, $this->launch_steps ?? [], true)) {
                return $label;
            }
        }

        return null;
    }

    public function initials(): string
    {
        $words = collect(preg_split('/[\s\'’-]+/', $this->name) ?: [])->filter();

        return mb_strtoupper($words->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }
}
