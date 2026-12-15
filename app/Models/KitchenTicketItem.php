<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenTicketItem extends Model
{
    protected $fillable = ['kitchen_ticket_id', 'order_item_id', 'name', 'quantity', 'notes'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(KitchenTicket::class, 'kitchen_ticket_id');
    }
}
