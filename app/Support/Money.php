<?php

namespace App\Support;

use App\Models\Establishment;

class Money
{
    public static function format(float|int|string|null $amount, ?Establishment $establishment = null): string
    {
        $establishment ??= Tenant::current();
        $decimals = $establishment?->currency_decimals ?? 0;
        $currency = $establishment?->currency ?? 'FC';

        // Espace insécable fine comme séparateur des milliers (usage français).
        return number_format((float) $amount, $decimals, ',', "\u{202F}").' '.$currency;
    }

    public static function round(float $amount, ?Establishment $establishment = null): float
    {
        $establishment ??= Tenant::current();

        return round($amount, $establishment?->currency_decimals ?? 0);
    }
}
