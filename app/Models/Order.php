<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = [
        'establishment_id', 'number', 'dining_table_id', 'user_id', 'waiter_id', 'cash_session_id', 'type', 'status',
        'payment_status', 'customer_name', 'guests', 'subtotal', 'discount', 'tax_amount', 'total',
        'amount_paid', 'notes', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => OrderType::class,
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Serveur·se qui a pris la commande en salle. */
    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function kitchenTickets(): HasMany
    {
        return $this->hasMany(KitchenTicket::class)->latest('id');
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function reference(): string
    {
        return 'CMD-'.str_pad((string) $this->number, 6, '0', STR_PAD_LEFT);
    }

    public function balance(): float
    {
        return max(0, round((float) $this->total - (float) $this->amount_paid, 2));
    }

    /** Numéro de facture (préfixe et longueur réglés dans les paramètres). */
    public function invoiceNumber(): string
    {
        return $this->documentNumber('invoice_prefix');
    }

    /** Numéro de devis. */
    public function quoteNumber(): string
    {
        return $this->documentNumber('quote_prefix');
    }

    private function documentNumber(string $prefixKey): string
    {
        $establishment = $this->establishment ?? Establishment::find($this->establishment_id);
        $padding = (int) ($establishment?->invoiceSetting('number_padding') ?? 6);

        return ($establishment?->invoiceSetting($prefixKey) ?? '').str_pad((string) $this->number, max(1, $padding), '0', STR_PAD_LEFT);
    }

    public function isOpen(): bool
    {
        return $this->status === OrderStatus::Open;
    }
}
