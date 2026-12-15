<?php

namespace App\Livewire\Settings;

use App\Enums\Permission;
use App\Models\ExchangeRate;
use App\Services\ExchangeRateService;
use App\Support\Currencies;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Onglet « Devise & taux de change ».
 * - Devise principale, décimales et taxe : permission settings.manage.
 * - Devise secondaire et taux (1 USD = X FC), manuel ou automatique : permission exchange.manage.
 */
class Currency extends Component
{
    public string $currency_code = 'CDF';
    public string $currency = 'FC';
    public int $currency_decimals = 0;
    public string $tax_rate = '0';

    public ?string $secondary_currency = 'USD';
    public string $exchange_rate = '';
    public string $exchange_rate_mode = 'manual';
    public bool $show_secondary_currency = false;
    public bool $accept_secondary_payments = false;

    /** Taux renvoyé par l'API, en attente de validation. */
    public ?float $marketRate = null;

    /** Montant du simulateur de conversion (devise secondaire). */
    public string $simulate = '10';

    public function mount(): void
    {
        abort_unless($this->canEditCurrency() || $this->canEditRate(), 403);
        $e = auth()->user()->establishment;
        $this->fill($e->only(['currency_code', 'currency', 'currency_decimals', 'secondary_currency', 'exchange_rate_mode', 'show_secondary_currency', 'accept_secondary_payments']));
        $this->tax_rate = (string) (float) $e->tax_rate;
        $this->exchange_rate = $e->exchange_rate ? $this->trimRate((float) $e->exchange_rate) : '';
    }

    public function canEditCurrency(): bool
    {
        return auth()->user()->hasPermission(Permission::SettingsManage);
    }

    public function canEditRate(): bool
    {
        return auth()->user()->hasPermission(Permission::ExchangeRateManage);
    }

    /** Choisir une devise propose son symbole et ses décimales usuelles. */
    public function updatedCurrencyCode(string $code): void
    {
        if (isset(Currencies::LIST[$code])) {
            $this->currency = Currencies::symbol($code);
            $this->currency_decimals = Currencies::decimals($code);
        }
        $this->marketRate = null;
    }

    public function updatedSecondaryCurrency(): void
    {
        $this->marketRate = null;
    }

    public function saveCurrency(): void
    {
        abort_unless($this->canEditCurrency(), 403);

        $data = $this->validate([
            'currency_code' => ['required', Rule::in(Currencies::codes())],
            'currency' => ['required', 'string', 'max:10'],
            'currency_decimals' => ['required', 'integer', 'between:0,3'],
            'tax_rate' => ['required', 'numeric', 'between:0,100'],
        ], [], ['currency_code' => 'devise', 'currency' => 'symbole', 'tax_rate' => 'taux de taxe']);

        auth()->user()->establishment->update($data);
        Flux::toast('Devise et taxes enregistrées.', variant: 'success');
    }

    public function saveRate(ExchangeRateService $rates): void
    {
        abort_unless($this->canEditRate(), 403);

        $this->validate([
            'secondary_currency' => ['nullable', Rule::in(Currencies::codes()), 'different:currency_code'],
            'exchange_rate' => ['nullable', 'required_with:secondary_currency', 'numeric', 'gt:0', 'max:999999999'],
            'exchange_rate_mode' => ['required', 'in:manual,auto'],
            'show_secondary_currency' => ['boolean'],
            'accept_secondary_payments' => ['boolean'],
        ], [
            'secondary_currency.different' => 'La devise secondaire doit être différente de la devise principale.',
        ], ['secondary_currency' => 'devise secondaire', 'exchange_rate' => 'taux de change']);

        $establishment = auth()->user()->establishment;
        $currencyChanged = $establishment->secondary_currency !== $this->secondary_currency;

        $establishment->update([
            'secondary_currency' => $this->secondary_currency ?: null,
            'exchange_rate_mode' => $this->exchange_rate_mode,
            'show_secondary_currency' => $this->secondary_currency ? $this->show_secondary_currency : false,
            'accept_secondary_payments' => $this->secondary_currency ? $this->accept_secondary_payments : false,
        ]);

        if (! $this->secondary_currency) {
            $establishment->update(['exchange_rate' => null]);
        } elseif ($currencyChanged || abs((float) $establishment->exchange_rate - (float) $this->exchange_rate) > 0.0000001) {
            $source = $this->marketRate !== null && abs($this->marketRate - (float) $this->exchange_rate) < 0.0000001 ? 'api' : 'manual';
            $rates->set($establishment->fresh(), (float) $this->exchange_rate, auth()->user(), $source);
        }

        $this->marketRate = null;
        Flux::toast('Taux de change enregistré.', variant: 'success');
    }

    /** Interroge l'API de change et propose le taux du marché (à valider). */
    public function fetchMarketRate(ExchangeRateService $rates): void
    {
        abort_unless($this->canEditRate(), 403);

        $establishment = auth()->user()->establishment->replicate();
        $establishment->secondary_currency = $this->secondary_currency;
        // La devise principale enregistrée fait foi.
        $establishment->currency_code = auth()->user()->establishment->currency_code;
        $establishment->integrations = auth()->user()->establishment->integrations;

        try {
            $this->marketRate = $rates->fetch($establishment);
            $this->exchange_rate = $this->trimRate($this->marketRate);
            Flux::toast('Taux du marché récupéré. Vérifiez-le puis enregistrez.', variant: 'success');
        } catch (ValidationException $e) {
            $this->addError('exchange_rate', collect($e->errors())->flatten()->first());
        }
    }

    private function trimRate(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 6, '.', ''), '0'), '.');
    }

    public function render()
    {
        $establishment = auth()->user()->establishment;
        $rate = is_numeric($this->exchange_rate) && (float) $this->exchange_rate > 0 ? (float) $this->exchange_rate : null;
        $amount = is_numeric($this->simulate) ? (float) $this->simulate : 0;

        return view('livewire.settings.currency', [
            'establishment' => $establishment,
            'currencies' => Currencies::options(),
            'rate' => $rate,
            'amount' => $amount,
            'history' => ExchangeRate::with('user')->latest()->latest('id')->limit(10)->get(),
            'hasSales' => \App\Models\Order::exists(),
        ]);
    }
}
