<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * API mobile de caisse : compte actif, rattaché à un établissement, caissier ou au-dessus.
 * Un compte désactivé perd son jeton.
 */
class EnsureApiCashier
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active || ! $user->establishment_id) {
            $token = $user?->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            return response()->json(['message' => 'Ce compte est désactivé.'], 401);
        }

        if (! $user->hasRole(Role::Cashier)) {
            return response()->json(['message' => 'Accès réservé au personnel de caisse.'], 403);
        }

        return $next($request);
    }
}
