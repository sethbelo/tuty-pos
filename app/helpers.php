<?php

use App\Support\Money;

if (! function_exists('money')) {
    /** Formate un montant dans la devise de l'établissement courant. */
    function money(float|int|string|null $amount, ?\App\Models\Establishment $establishment = null): string
    {
        return Money::format($amount, $establishment);
    }
}

if (! function_exists('money_secondary')) {
    /** Équivalent en devise secondaire (ex. « ≈ 9,12 $ »), ou null si l'affichage est désactivé. */
    function money_secondary(float|int|string|null $amount, ?\App\Models\Establishment $establishment = null): ?string
    {
        $value = Money::secondary($amount, $establishment);

        return $value ? '≈ '.$value : null;
    }
}

if (! function_exists('qty')) {
    /** Formate une quantité sans décimales inutiles. */
    function qty(float|int|string|null $value): string
    {
        $value = (float) $value;

        return rtrim(rtrim(number_format($value, 3, ',', "\u{202F}"), '0'), ',');
    }
}
