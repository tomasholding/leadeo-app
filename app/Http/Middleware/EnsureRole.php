<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /** Utilisation : role:staff, role:admin, role:artisan */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user && $user->active, 403);

        $ok = collect($roles)->contains(fn ($role) => match ($role) {
            'staff' => $user->isStaff(),
            default => $user->role === $role,
        });
        abort_unless($ok, 403);

        return $next($request);
    }
}
