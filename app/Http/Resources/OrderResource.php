<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Commande avec ses lignes, ses paiements et ses bons de cuisine. */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $secondary = Money::secondary($this->balance());

        return [
            'id' => $this->id,
            'number' => $this->number,
            'reference' => $this->reference(),
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->payment_status->value,
            'payment_status_label' => $this->payment_status->label(),
            'table' => $this->whenLoaded('table', fn () => $this->table ? [
                'id' => $this->table->id,
                'name' => $this->table->name,
                'room' => $this->table->room?->name,
            ] : null),
            'guests' => $this->guests,
            'cashier' => $this->whenLoaded('user', fn () => $this->user?->name),
            'waiter' => $this->whenLoaded('waiter', fn () => $this->waiter?->name),
            'items_count' => $this->whenCounted('items', fn () => $this->items_count, fn () => $this->relationLoaded('items') ? $this->items->count() : null),
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'tax_amount' => (float) $this->tax_amount,
            'total' => (float) $this->total,
            'amount_paid' => (float) $this->amount_paid,
            'balance' => $this->balance(),
            'labels' => [
                'subtotal' => Money::format($this->subtotal),
                'discount' => Money::format($this->discount),
                'tax_amount' => Money::format($this->tax_amount),
                'total' => Money::format($this->total),
                'amount_paid' => Money::format($this->amount_paid),
                'balance' => Money::format($this->balance()),
                'balance_secondary' => $secondary ? '≈ '.$secondary : null,
            ],
            'unsent_kitchen' => $this->whenLoaded('items', fn () => (float) $this->items
                ->filter(fn ($i) => $i->product?->category?->sends_to_kitchen)
                ->sum(fn ($i) => $i->unsentQuantity())),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->name,
                'quantity' => (float) $item->quantity,
                'sent_quantity' => (float) $item->sent_quantity,
                'unit_price' => (float) $item->unit_price,
                'total' => (float) $item->total,
                'total_label' => Money::format($item->total),
                'unit_price_label' => Money::format($item->unit_price),
                'notes' => $item->notes,
                'kitchen' => (bool) $item->product?->category?->sends_to_kitchen,
            ])->values()),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($p) => [
                'id' => $p->id,
                'method' => $p->method->value,
                'method_label' => $p->method->label(),
                'amount' => (float) $p->amount,
                'amount_label' => Money::format($p->amount),
                'tendered' => $p->tendered !== null ? (float) $p->tendered : null,
                'change' => (float) $p->change,
                'change_label' => Money::format($p->change),
                'reference' => $p->reference,
                'foreign' => $p->currency ? Money::formatIn($p->foreign_amount, $p->currency) : null,
                'created_at' => $p->created_at?->toIso8601String(),
            ])->values()),
            'kitchen_tickets' => $this->whenLoaded('kitchenTickets', fn () => $this->kitchenTickets->map(fn ($t) => [
                'id' => $t->id,
                'reference' => $t->reference(),
                'status' => $t->status->value,
                'status_label' => $t->status->label(),
                'created_at' => $t->created_at?->toIso8601String(),
            ])->values()),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
        ];
    }
}
