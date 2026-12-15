<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'name', 'unit_price', 'quantity', 'sent_quantity', 'total', 'notes'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'quantity' => 'decimal:3',
            'sent_quantity' => 'decimal:3',
            'total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Quantité pas encore envoyée en cuisine. */
    public function unsentQuantity(): float
    {
        return max(0, round((float) $this->quantity - (float) $this->sent_quantity, 3));
    }
}
