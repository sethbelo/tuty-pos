<?php

namespace App\Services;

use App\Models\Establishment;
use App\Models\ExchangeRate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Taux de change de l'établissement : 1 {devise secondaire} = X {devise principale}.
 * Le taux est fixé à la main ou récupéré auprès d'une API (par défaut open.er-api.com, sans clé).
 */
class ExchangeRateService
{
    public function set(Establishment $establishment, float $rate, ?User $user = null, string $source = 'manual'): ExchangeRate
    {
        if ($rate <= 0) {
            throw ValidationException::withMessages(['exchange_rate' => 'Le taux de change doit être supérieur à zéro.']);
        }
        if (! $establishment->secondary_currency || $establishment->secondary_currency === $establishment->currency_code) {
            throw ValidationException::withMessages(['exchange_rate' => 'Choisissez une devise secondaire différente de la devise principale.']);
        }

        return DB::transaction(function () use ($establishment, $rate, $user, $source) {
            $establishment->update(['exchange_rate' => $rate, 'exchange_rate_updated_at' => now()]);

            return ExchangeRate::create([
                'establishment_id' => $establishment->id,
                'user_id' => $user?->id,
                'base' => $establishment->secondary_currency,
                'quote' => $establishment->currency_code,
                'rate' => $rate,
                'source' => $source,
            ]);
        });
    }

    /** Interroge l'API configurée et renvoie le taux du marché, sans l'enregistrer. */
    public function fetch(Establishment $establishment): float
    {
        $base = $establishment->secondary_currency;
        $quote = $establishment->currency_code;
        if (! $base || $base === $quote) {
            throw ValidationException::withMessages(['exchange_rate' => 'Choisissez une devise secondaire différente de la devise principale.']);
        }

        $url = str_replace(['{base}', '{quote}'], [$base, $quote], (string) $establishment->integration('exchange_api_url'));
        if (! preg_match('#^https://#i', $url)) {
            throw ValidationException::withMessages(['exchange_rate' => 'L\'adresse de l\'API de change doit commencer par https://.']);
        }

        try {
            $request = Http::timeout(8)->acceptJson();
            if ($key = $establishment->integration('exchange_api_key')) {
                $request = $request->withToken($key);
            }
            $json = $request->get($url)->throw()->json();
        } catch (Throwable) {
            throw ValidationException::withMessages(['exchange_rate' => 'Le service de taux de change ne répond pas. Réessayez ou saisissez le taux à la main.']);
        }

        // Formats acceptés : { rates: { CDF: 2850 } } (open.er-api, exchangerate.host…) ou { conversion_rate: 2850 }.
        $rate = data_get($json, 'rates.'.$quote) ?? data_get($json, 'conversion_rates.'.$quote) ?? data_get($json, 'conversion_rate');
        if (! is_numeric($rate) || (float) $rate <= 0) {
            throw ValidationException::withMessages(['exchange_rate' => "Le service n'a pas renvoyé de taux {$base} → {$quote}."]);
        }

        return (float) $rate;
    }

    /** Récupère le taux du marché et l'enregistre. */
    public function refresh(Establishment $establishment, ?User $user = null): ExchangeRate
    {
        return $this->set($establishment, $this->fetch($establishment), $user, 'api');
    }
}
