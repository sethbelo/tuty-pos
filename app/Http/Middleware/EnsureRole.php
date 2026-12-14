<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige un rôle minimal. Les rôles sont hiérarchiques : admin > gérant > caissier.
 * Usage : ->middleware('role:manager')
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        abort_unless($user && $user->hasRole(Role::from($role)), 403, 'Accès réservé.');

        return $next($request);
    }
}
