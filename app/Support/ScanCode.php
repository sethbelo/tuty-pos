<?php

namespace App\Support;

use App\Models\Product;

/**
 * Lecture d'un code scanné (douchette code-barres, QR code, caméra).
 * Un QR code peut contenir le code brut, une adresse (…/p/CODE ou ?code=CODE)
 * ou un petit JSON {"code": "…"}.
 */
class ScanCode
{
    public static function normalize(string $raw): string
    {
        $raw = trim($raw);

        if (str_starts_with($raw, '{')) {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $raw = (string) ($json['code'] ?? $json['barcode'] ?? $json['sku'] ?? $raw);
            }
        } elseif (preg_match('#^https?://#i', $raw)) {
            parse_str((string) parse_url($raw, PHP_URL_QUERY), $query);
            $raw = (string) ($query['code'] ?? $query['barcode'] ?? $query['sku']
                ?? basename((string) parse_url($raw, PHP_URL_PATH)));
        }

        return mb_substr(trim($raw), 0, 64);
    }

    /** Article actif de l'établissement courant dont le code-barres ou la référence correspond. */
    public static function findProduct(string $raw): ?Product
    {
        $code = self::normalize($raw);
        if ($code === '') {
            return null;
        }

        return Product::where('is_active', true)
            ->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code))
            ->orderByRaw('CASE WHEN barcode = ? THEN 0 ELSE 1 END', [$code])
            ->first();
    }
}
