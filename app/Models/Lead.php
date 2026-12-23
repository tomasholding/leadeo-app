<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lead extends Model
{
    protected $guarded = ['id', 'reference'];

    /** Avant transmission : visible uniquement côté LEADEO. */
    public const PRE_STATUSES = [
        'a_verifier' => 'À vérifier',
        'a_rappeler' => 'À rappeler',
        'ecarte' => 'Écartée',
    ];

    /** Pipeline de l'artisan, dans l'ordre. */
    public const PIPELINE = [
        'nouveau' => 'Nouvelle demande',
        'contacte' => 'Contacté',
        'visite' => 'Visite prévue',
        'devis_a_faire' => 'Devis à faire',
        'devis_envoye' => 'Devis envoyé',
        'signe' => 'Signé',
    ];

    public const LOST = 'perdu';

    public const SOURCES = [
        'site' => 'Site internet',
        'ads' => 'Google Ads',
        'partenaire' => 'Partenaire',
        'recommandation' => 'Recommandation client',
        'travaux_sup' => 'Travaux supplémentaires',
        'artisan' => 'Client de l’artisan',
        'manuel' => 'Saisie LEADEO',
    ];

    public const CATEGORIES = [
        'nouveau_client' => 'Nouveau client',
        'premier_partenaire' => '1er chantier d’un partenaire',
        'suivant' => 'Recommandation, travaux sup., chantier suivant',
        'hors_commission' => 'Hors commission',
    ];

    public const DISCARD_REASONS = [
        'Hors zone', 'Injoignable', 'Doublon', 'Budget trop faible', 'Service non proposé', 'Autre',
    ];

    public const LOST_REASONS = [
        'Trop cher', 'A choisi un autre artisan', 'Projet abandonné', 'Injoignable', 'Délais', 'Autre',
    ];

    protected function casts(): array
    {
        return [
            'brief' => 'array',
            'transmitted_at' => 'datetime',
            'quote_sent_at' => 'datetime',
            'signed_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'quote_amount_ht' => 'decimal:2',
            'commission_rate' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Lead $lead) {
            $lead->reference = 'P-'.now()->format('y').'-'.str_pad((string) $lead->id, 4, '0', STR_PAD_LEFT);
            $lead->saveQuietly();
        });
    }

    public static function statusLabel(string $status): string
    {
        return self::PIPELINE[$status] ?? self::PRE_STATUSES[$status] ?? ($status === self::LOST ? 'Perdu' : $status);
    }

    // Relations

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'parent_lead_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LeadEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LeadPayment::class)->orderBy('position');
    }

    public function commission(): HasOne
    {
        return $this->hasOne(Commission::class);
    }

    // Portées

    /** Ce qu'un utilisateur a le droit de voir. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $ids = $user->visibleArtisanIds();

        if ($user->isArtisan()) {
            return $query->whereIn('artisan_id', $ids)->whereNotNull('transmitted_at');
        }
        if ($ids === null) {
            return $query;
        }

        // Commercial : ses artisans, plus les demandes pas encore attribuées.
        return $query->where(fn ($q) => $q->whereIn('artisan_id', $ids)->orWhereNull('artisan_id'));
    }

    public function scopeInPipeline(Builder $query): Builder
    {
        return $query->whereIn('status', array_keys(self::PIPELINE));
    }

    public function scopeToVerify(Builder $query): Builder
    {
        return $query->whereIn('status', ['a_verifier', 'a_rappeler']);
    }

    // Aides

    public function isTransmitted(): bool
    {
        return $this->transmitted_at !== null;
    }

    public function isSigned(): bool
    {
        return $this->signed_at !== null;
    }

    public function sourceLabel(): string
    {
        if ($this->source === 'partenaire' && $this->partner) {
            return $this->partner->name;
        }

        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function daysInStatus(): int
    {
        return (int) ($this->status_changed_at ?? $this->created_at)->diffInDays(now());
    }

    /** Montant affiché : le devis HT s'il existe, sinon l'estimation. */
    public function displayAmount(): ?float
    {
        return $this->quote_amount_ht !== null ? (float) $this->quote_amount_ht : ($this->estimated_amount ? (float) $this->estimated_amount : null);
    }

    public function log(string $type, string $description, array $data = [], ?User $user = null): LeadEvent
    {
        return $this->events()->create([
            'user_id' => $user?->id ?? auth()->id(),
            'type' => $type,
            'description' => $description,
            'data' => $data ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
