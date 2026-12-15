<?php

namespace App\Support;

/** Devises proposées dans les paramètres (code ISO 4217 → nom, symbole, décimales usuelles). */
class Currencies
{
    public const LIST = [
        'CDF' => ['Franc congolais', 'FC', 0],
        'USD' => ['Dollar américain', '$', 2],
        'EUR' => ['Euro', '€', 2],
        'XAF' => ['Franc CFA (CEMAC)', 'FCFA', 0],
        'XOF' => ['Franc CFA (UEMOA)', 'FCFA', 0],
        'RWF' => ['Franc rwandais', 'FRw', 0],
        'BIF' => ['Franc burundais', 'FBu', 0],
        'UGX' => ['Shilling ougandais', 'USh', 0],
        'KES' => ['Shilling kényan', 'KSh', 2],
        'TZS' => ['Shilling tanzanien', 'TSh', 0],
        'ZMW' => ['Kwacha zambien', 'ZK', 2],
        'AOA' => ['Kwanza angolais', 'Kz', 2],
        'NGN' => ['Naira nigérian', '₦', 2],
        'GHS' => ['Cedi ghanéen', 'GH₵', 2],
        'MAD' => ['Dirham marocain', 'DH', 2],
        'ZAR' => ['Rand sud-africain', 'R', 2],
        'GBP' => ['Livre sterling', '£', 2],
        'CHF' => ['Franc suisse', 'CHF', 2],
        'CAD' => ['Dollar canadien', 'CA$', 2],
        'CNY' => ['Yuan chinois', '¥', 2],
    ];

    public static function codes(): array
    {
        return array_keys(self::LIST);
    }

    public static function name(string $code): string
    {
        return self::LIST[$code][0] ?? $code;
    }

    public static function symbol(?string $code): string
    {
        return self::LIST[$code][1] ?? (string) $code;
    }

    public static function decimals(string $code): int
    {
        return self::LIST[$code][2] ?? 2;
    }

    public static function options(): array
    {
        return collect(self::LIST)->mapWithKeys(fn ($c, $code) => [$code => $code.' — '.$c[0].' ('.$c[1].')'])->all();
    }
}
