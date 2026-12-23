<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'artisan_id', 'phone', 'active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Administrateur',
        'commercial' => 'Commercial',
        'artisan' => 'Artisan',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    /** L'entreprise de l'utilisateur artisan. */
    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }

    /** Les artisans confiés à un commercial. */
    public function assignedArtisans(): BelongsToMany
    {
        return $this->belongsToMany(Artisan::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCommercial(): bool
    {
        return $this->role === 'commercial';
    }

    public function isArtisan(): bool
    {
        return $this->role === 'artisan';
    }

    /** Espace LEADEO : administrateur ou commercial. */
    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'commercial'], true);
    }

    /**
     * Identifiants des artisans que l'utilisateur peut voir.
     * null = tous (administrateur).
     *
     * @return array<int>|null
     */
    public function visibleArtisanIds(): ?array
    {
        return match ($this->role) {
            'admin' => null,
            'commercial' => $this->assignedArtisans()->pluck('artisans.id')->all(),
            'artisan' => $this->artisan_id ? [$this->artisan_id] : [],
            default => [],
        };
    }

    public function canSeeArtisan(?int $artisanId): bool
    {
        if ($artisanId === null) {
            return $this->isStaff();
        }
        $ids = $this->visibleArtisanIds();

        return $ids === null || in_array($artisanId, $ids, true);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(collect($parts)->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0] ?? $this->name;
    }
}
