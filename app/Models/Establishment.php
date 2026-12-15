<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Support\Currencies;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Establishment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'legal_name', 'address', 'city', 'phone', 'email', 'tax_id', 'registry_number',
        'currency', 'currency_decimals', 'tax_rate', 'logo_path', 'receipt_header', 'receipt_footer',
        'receipt_legal', 'receipt_format', 'receipt_show_logo',
        'currency_code', 'secondary_currency', 'exchange_rate', 'exchange_rate_mode', 'exchange_rate_updated_at',
        'show_secondary_currency', 'accept_secondary_payments', 'role_permissions', 'integrations', 'invoice_settings',
    ];

    /** Valeurs par défaut des factures et devis. */
    public const INVOICE_DEFAULTS = [
        'invoice_prefix' => 'FAC-',
        'quote_prefix' => 'DEV-',
        'number_padding' => 6,
        'quote_validity_days' => 30,
        'payment_terms' => 'Paiement à réception.',
        'bank_details' => null,
        'invoice_notes' => null,
        'quote_notes' => 'Devis valable sous réserve de disponibilité des produits.',
        'show_signature' => true,
    ];

    /** Valeurs par défaut des intégrations (API). */
    public const INTEGRATION_DEFAULTS = [
        'exchange_api_url' => 'https://open.er-api.com/v6/latest/{base}',
        'exchange_api_key' => null,
        'mobile_money_provider' => null,
        'mobile_money_merchant' => null,
        'mobile_money_key' => null,
        'mobile_money_secret' => null,
        'sms_provider' => null,
        'sms_sender' => null,
        'sms_key' => null,
        'smtp_host' => null,
        'smtp_port' => null,
        'smtp_username' => null,
        'smtp_password' => null,
        'smtp_from' => null,
        'webhook_url' => null,
        'webhook_secret' => null,
    ];

    /** Clés d'intégration secrètes : jamais renvoyées au navigateur. */
    public const SECRET_KEYS = ['exchange_api_key', 'mobile_money_key', 'mobile_money_secret', 'sms_key', 'smtp_password', 'webhook_secret'];

    protected function casts(): array
    {
        return [
            'currency_decimals' => 'integer',
            'tax_rate' => 'decimal:2',
            'receipt_show_logo' => 'boolean',
            'exchange_rate' => 'decimal:6',
            'exchange_rate_updated_at' => 'datetime',
            'show_secondary_currency' => 'boolean',
            'accept_secondary_payments' => 'boolean',
            'role_permissions' => 'array',
            'integrations' => 'encrypted:array',
            'invoice_settings' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function exchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    /** Permissions accordées à un rôle dans cet établissement. */
    public function permissionsFor(Role $role): array
    {
        if ($role === Role::Admin) {
            return Permission::values();
        }

        $custom = $this->role_permissions[$role->value] ?? null;

        return is_array($custom) ? Permission::sanitize($custom, $role) : Permission::defaultsFor($role);
    }

    public function invoiceSetting(string $key): mixed
    {
        return ($this->invoice_settings ?? [])[$key] ?? self::INVOICE_DEFAULTS[$key] ?? null;
    }

    public function integration(string $key): mixed
    {
        $value = ($this->integrations ?? [])[$key] ?? null;

        return filled($value) ? $value : (self::INTEGRATION_DEFAULTS[$key] ?? null);
    }

    /** La devise secondaire est utilisable (définie, différente de la principale, avec un taux). */
    public function hasSecondaryCurrency(): bool
    {
        return $this->secondary_currency
            && $this->secondary_currency !== $this->currency_code
            && (float) $this->exchange_rate > 0;
    }

    /** Montant en devise principale → devise secondaire. */
    public function toSecondary(float|int|string|null $amount): ?float
    {
        return $this->hasSecondaryCurrency() ? (float) $amount / (float) $this->exchange_rate : null;
    }

    /** Montant en devise secondaire → devise principale (arrondi selon la devise principale). */
    public function fromSecondary(float|int|string|null $amount): float
    {
        return round((float) $amount * (float) $this->exchange_rate, $this->currency_decimals ?? 0);
    }

    public function secondarySymbol(): string
    {
        return Currencies::symbol($this->secondary_currency);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /** Logo encodé en data URI (fiable à l'impression, quel que soit l'hôte). */
    public function logoDataUri(): ?string
    {
        if (! $this->logo_path || ! Storage::disk('public')->exists($this->logo_path)) {
            return null;
        }
        $mime = Storage::disk('public')->mimeType($this->logo_path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($this->logo_path));
    }
}
