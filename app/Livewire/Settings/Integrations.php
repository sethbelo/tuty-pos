<?php

namespace App\Livewire\Settings;

use App\Enums\Permission;
use App\Models\Establishment;
use App\Services\ExchangeRateService;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Onglet « API & intégrations ». Les identifiants sont chiffrés en base.
 * Les clés secrètes ne sont jamais renvoyées au navigateur : un champ laissé vide conserve la valeur enregistrée.
 */
class Integrations extends Component
{
    /** Valeurs non secrètes. */
    public array $config = [];

    /** Nouvelles valeurs des clés secrètes (vides = inchangées). */
    public array $secrets = [];

    /** Clés secrètes à effacer à l'enregistrement. */
    public array $clear = [];

    public ?string $testResult = null;

    public function mount(): void
    {
        $this->authorize(Permission::SettingsManage->value);
        $stored = auth()->user()->establishment->integrations ?? [];

        foreach (Establishment::INTEGRATION_DEFAULTS as $key => $default) {
            if (in_array($key, Establishment::SECRET_KEYS, true)) {
                $this->secrets[$key] = '';
            } else {
                $this->config[$key] = $stored[$key] ?? $default;
            }
        }
    }

    public function save(): void
    {
        $this->authorize(Permission::SettingsManage->value);

        $this->validate([
            // {base} et {quote} sont des marqueurs : on vérifie l'URL une fois remplacés.
            'config.exchange_api_url' => ['required', 'starts_with:https://', 'max:255', function ($attribute, $value, $fail) {
                if (! filter_var(str_replace(['{base}', '{quote}'], ['USD', 'CDF'], (string) $value), FILTER_VALIDATE_URL)) {
                    $fail('L\'adresse de l\'API n\'est pas une URL valide.');
                }
            }],
            'config.mobile_money_provider' => ['nullable', 'in:mpesa,orange,airtel,afrimoney,other'],
            'config.mobile_money_merchant' => ['nullable', 'string', 'max:100'],
            'config.sms_provider' => ['nullable', 'in:twilio,africastalking,infobip,other'],
            'config.sms_sender' => ['nullable', 'string', 'max:20'],
            'config.smtp_host' => ['nullable', 'string', 'max:255'],
            'config.smtp_port' => ['nullable', 'integer', 'between:1,65535'],
            'config.smtp_username' => ['nullable', 'string', 'max:255'],
            'config.smtp_from' => ['nullable', 'email', 'max:255'],
            'config.webhook_url' => ['nullable', 'url:https', 'max:255'],
            'secrets.*' => ['nullable', 'string', 'max:500'],
        ], [
            'config.exchange_api_url.starts_with' => 'L\'adresse de l\'API doit commencer par https://.',
            'config.webhook_url.url' => 'L\'adresse du webhook doit être une URL https://.',
        ], [
            'config.exchange_api_url' => 'adresse de l\'API de change',
            'config.smtp_port' => 'port SMTP',
            'config.smtp_from' => 'adresse d\'expédition',
        ]);

        $establishment = auth()->user()->establishment;
        $data = $establishment->integrations ?? [];

        foreach ($this->config as $key => $value) {
            if (array_key_exists($key, Establishment::INTEGRATION_DEFAULTS)) {
                $data[$key] = filled($value) ? $value : null;
            }
        }
        foreach (Establishment::SECRET_KEYS as $key) {
            if (! empty($this->clear[$key])) {
                $data[$key] = null;
            } elseif (filled($this->secrets[$key] ?? null)) {
                $data[$key] = $this->secrets[$key];
            }
        }

        $establishment->update(['integrations' => $data]);
        $this->secrets = array_fill_keys(Establishment::SECRET_KEYS, '');
        $this->clear = [];
        Flux::toast('Intégrations enregistrées.', variant: 'success');
    }

    /** Vérifie l'API de change avec la configuration saisie. */
    public function testExchangeApi(ExchangeRateService $rates): void
    {
        $this->authorize(Permission::SettingsManage->value);
        $this->validate(['config.exchange_api_url' => ['required', 'starts_with:https://', 'max:255']], [
            'config.exchange_api_url.starts_with' => 'L\'adresse de l\'API doit commencer par https://.',
        ]);

        $establishment = auth()->user()->establishment;
        $probe = $establishment->replicate();
        $probe->integrations = array_merge($establishment->integrations ?? [], array_filter([
            'exchange_api_url' => $this->config['exchange_api_url'],
            'exchange_api_key' => $this->secrets['exchange_api_key'] ?? null,
        ]));

        try {
            $rate = $rates->fetch($probe);
            $this->testResult = 'Connexion réussie : 1 '.$probe->secondary_currency.' = '.number_format($rate, 2, ',', "\u{202F}").' '.$probe->currency_code;
            $this->resetErrorBag('config.exchange_api_url');
        } catch (ValidationException $e) {
            $this->testResult = null;
            $this->addError('config.exchange_api_url', collect($e->errors())->flatten()->first());
        }
    }

    public function render()
    {
        $stored = auth()->user()->establishment->integrations ?? [];

        return view('livewire.settings.integrations', [
            'hasSecret' => collect(Establishment::SECRET_KEYS)->mapWithKeys(fn ($k) => [$k => filled($stored[$k] ?? null)])->all(),
        ]);
    }
}
