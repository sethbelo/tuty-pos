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

    /** Formate un montant dans une devise donnée par son code ISO (ex. 12,50 $). */
    public static function formatIn(float|int|string|null $amount, string $code, ?int $decimals = null): string
    {
        $decimals ??= Currencies::decimals($code);

        return number_format((float) $amount, $decimals, ',', "\u{202F}").' '.Currencies::symbol($code);
    }

    /** Équivalent d'un montant (devise principale) dans la devise secondaire, ou null si désactivée. */
    public static function secondary(float|int|string|null $amount, ?Establishment $establishment = null): ?string
    {
        $establishment ??= Tenant::current();
        if (! $establishment?->show_secondary_currency || ! $establishment->hasSecondaryCurrency()) {
            return null;
        }

        return self::formatIn($establishment->toSecondary($amount), $establishment->secondary_currency);
    }

    public static function round(float $amount, ?Establishment $establishment = null): float
    {
        $establishment ??= Tenant::current();

        return round($amount, $establishment?->currency_decimals ?? 0);
    }
}
