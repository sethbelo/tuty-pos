<?php

namespace App\Support;

use App\Models\Establishment;
use Illuminate\Support\Facades\Auth;

/**
 * Résout l'établissement courant (celui de l'utilisateur connecté).
 * Toutes les données métier sont filtrées sur cet identifiant.
 */
class Tenant
{
    public static function id(): ?int
    {
        return Auth::user()?->establishment_id;
    }

    public static function current(): ?Establishment
    {
        return Auth::user()?->establishment;
    }
}
