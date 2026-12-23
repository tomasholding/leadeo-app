<?php

namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Models\Lead;

abstract class Controller
{
    /** Refuse l'accès à un dossier qui n'est pas dans le périmètre de l'utilisateur. */
    protected function authorizeLead(Lead $lead): void
    {
        $user = auth()->user();
        if ($user->isArtisan()) {
            abort_unless($lead->artisan_id === $user->artisan_id && $lead->isTransmitted(), 404);

            return;
        }
        abort_unless($user->canSeeArtisan($lead->artisan_id), 404);
    }

    protected function authorizeArtisan(Artisan $artisan): void
    {
        abort_unless(auth()->user()->canSeeArtisan($artisan->id), 404);
    }

    /** Liste des artisans visibles par l'utilisateur connecté. */
    protected function visibleArtisans()
    {
        $ids = auth()->user()->visibleArtisanIds();

        return Artisan::query()->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->get();
    }
}
