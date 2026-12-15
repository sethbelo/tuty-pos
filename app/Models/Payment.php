<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = [
        'establishment_id', 'order_id', 'user_id', 'cash_session_id', 'method', 'amount', 'tendered', 'change', 'reference',
        'currency', 'foreign_amount', 'exchange_rate',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'tendered' => 'decimal:2',
            'change' => 'decimal:2',
            'foreign_amount' => 'decimal:2',
            'exchange_rate' => 'decimal:6',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): string
    {
        return 'PAY-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
