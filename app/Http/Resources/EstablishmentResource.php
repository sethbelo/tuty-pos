<?php

namespace App\Http\Resources;

use App\Enums\PaymentMethod;
use App\Enums\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Réglages utiles à la caisse mobile : devises, taxe, ticket, moyens de paiement. */
class EstablishmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'address' => $this->address,
            'city' => $this->city,
            'phone' => $this->phone,
            'logo_url' => $this->logoUrl(),
            'currency' => $this->currency,
            'currency_code' => $this->currency_code,
            'currency_decimals' => (int) ($this->currency_decimals ?? 0),
            'tax_rate' => (float) $this->tax_rate,
            'secondary_currency' => $this->hasSecondaryCurrency() ? [
                'code' => $this->secondary_currency,
                'symbol' => $this->secondarySymbol(),
                'rate' => (float) $this->exchange_rate,
                'show' => (bool) $this->show_secondary_currency,
                'accept_payments' => (bool) $this->accept_secondary_payments
                    && (bool) $user?->hasPermission(Permission::PosForeignCurrency),
            ] : null,
            'receipt' => [
                'header' => $this->receipt_header,
                'footer' => $this->receipt_footer,
                'legal' => $this->receipt_legal,
            ],
            'payment_methods' => collect(PaymentMethod::cases())
                ->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()])->values(),
        ];
    }
}
