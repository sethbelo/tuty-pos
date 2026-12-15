<?php

use App\Models\Establishment;
use App\Services\ExchangeRateService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Validation\ValidationException;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tuty:taux-de-change', function (ExchangeRateService $rates) {
    $establishments = Establishment::where('exchange_rate_mode', 'auto')->whereNotNull('secondary_currency')->get();

    foreach ($establishments as $establishment) {
        try {
            $rate = $rates->refresh($establishment);
            $this->info("{$establishment->name} : 1 {$rate->base} = {$rate->rate} {$rate->quote}");
        } catch (ValidationException $e) {
            $this->error("{$establishment->name} : ".collect($e->errors())->flatten()->first());
        }
    }

    if ($establishments->isEmpty()) {
        $this->comment('Aucun établissement en mise à jour automatique du taux.');
    }
})->purpose('Met à jour le taux de change des établissements en mode automatique');

// Chaque jour à 7 h : taux du marché pour les établissements en mode automatique.
Schedule::command('tuty:taux-de-change')->dailyAt('07:00');
