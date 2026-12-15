<?php

namespace App\Services;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Models\CashSession;
use App\Models\DiningTable;
use App\Models\Establishment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cycle de vie d'une commande : ouverture, lignes, encaissement, clôture, annulation.
 */
class OrderService
{
    public function __construct(private StockService $stock) {}

    public function open(User $user, ?DiningTable $table = null, ?OrderType $type = null): Order
    {
        if ($table && $table->openOrder()->exists()) {
            return $table->openOrder()->first();
        }

        return DB::transaction(function () use ($user, $table, $type) {
            Establishment::whereKey($user->establishment_id)->lockForUpdate()->first();
            $next = (int) Order::withoutGlobalScopes()->where('establishment_id', $user->establishment_id)->max('number') + 1;

            return Order::create([
                'establishment_id' => $user->establishment_id,
                'number' => $next,
                'dining_table_id' => $table?->id,
                'user_id' => $user->id,
                'cash_session_id' => $user->openCashSession()?->id,
                'type' => $type ?? ($table ? OrderType::DineIn : OrderType::Takeaway),
                'status' => OrderStatus::Open,
                'payment_status' => PaymentStatus::Unpaid,
            ]);
        });
    }

    /**
     * Ajoute un article. Une ligne avec une remarque (« sans piment »…) reste
     * séparée ; sinon la quantité s'ajoute à la ligne existante.
     */
    public function addProduct(Order $order, Product $product, float $quantity = 1, ?string $notes = null): OrderItem
    {
        $this->ensureOpen($order);

        if ($product->establishment_id !== $order->establishment_id) {
            abort(404);
        }

        $notes = filled($notes) ? mb_substr(trim($notes), 0, 255) : null;
        $item = $notes ? null : $order->items()->where('product_id', $product->id)->whereNull('notes')->first();

        if ($item) {
            $item->quantity = (float) $item->quantity + $quantity;
            $item->total = round((float) $item->unit_price * (float) $item->quantity, 2);
            $item->save();
        } else {
            $item = $order->items()->create([
                'product_id' => $product->id,
                'name' => $product->name,
                'unit_price' => $product->price,
                'quantity' => $quantity,
                'total' => round((float) $product->price * $quantity, 2),
                'notes' => $notes,
            ]);
        }

        $this->recalculate($order);

        return $item;
    }

    public function setQuantity(OrderItem $item, float $quantity): void
    {
        $order = $item->order;
        $this->ensureOpen($order);

        if ($quantity <= 0) {
            $item->delete();
        } else {
            $item->update([
                'quantity' => $quantity,
                'total' => round((float) $item->unit_price * $quantity, 2),
            ]);
        }

        $this->recalculate($order);
    }

    public function setDiscount(Order $order, float $discount): void
    {
        $this->ensureOpen($order);
        $order->discount = max(0, min($discount, (float) $order->subtotal));
        $this->recalculate($order);
    }

    public function recalculate(Order $order): Order
    {
        $establishment = $order->establishment ?? Establishment::find($order->establishment_id);
        $subtotal = round((float) $order->items()->sum('total'), 2);
        $discount = min((float) $order->discount, $subtotal);
        $total = round($subtotal - $discount, 2);
        $rate = (float) ($establishment->tax_rate ?? 0);

        $order->forceFill([
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            // Prix TTC : la taxe est incluse dans le total.
            'tax_amount' => $rate > 0 ? round($total * $rate / (100 + $rate), 2) : 0,
        ]);
        $order->payment_status = $this->paymentStatusFor($order);
        $order->save();

        return $order;
    }

    /**
     * Enregistre un paiement. Pour les espèces, $amount est le montant remis :
     * seul le solde dû est imputé, le reste est rendu en monnaie.
     */
    /**
     * @param  array{currency: string, foreign_amount: float, exchange_rate: float}|null  $foreign
     *                                                                                              paiement reçu en devise secondaire ($amount est alors déjà converti en devise principale)
     */
    public function pay(Order $order, User $user, PaymentMethod $method, float $amount, ?string $reference = null, ?array $foreign = null): Payment
    {
        if ($order->status === OrderStatus::Cancelled) {
            throw ValidationException::withMessages(['amount' => 'Cette commande est annulée.']);
        }
        if (! $order->items()->exists()) {
            throw ValidationException::withMessages(['amount' => 'La commande ne contient aucun article.']);
        }

        $balance = $order->balance();
        if ($balance <= 0) {
            throw ValidationException::withMessages(['amount' => 'Cette commande est déjà soldée.']);
        }
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Le montant doit être supérieur à zéro.']);
        }
        if ($method !== PaymentMethod::Cash && $amount > $balance) {
            throw ValidationException::withMessages(['amount' => 'Le montant dépasse le solde dû.']);
        }

        return DB::transaction(function () use ($order, $user, $method, $amount, $reference, $balance, $foreign) {
            $applied = min($amount, $balance);
            $session = $user->openCashSession();

            $payment = Payment::create([
                'establishment_id' => $order->establishment_id,
                'order_id' => $order->id,
                'user_id' => $user->id,
                'cash_session_id' => $session?->id,
                'method' => $method,
                'amount' => $applied,
                'tendered' => $method === PaymentMethod::Cash ? $amount : null,
                'change' => $method === PaymentMethod::Cash ? round($amount - $applied, 2) : 0,
                'reference' => $reference,
                'currency' => $foreign['currency'] ?? null,
                'foreign_amount' => $foreign['foreign_amount'] ?? null,
                'exchange_rate' => $foreign['exchange_rate'] ?? null,
            ]);

            $order->amount_paid = round((float) $order->amount_paid + $applied, 2);
            $order->payment_status = $this->paymentStatusFor($order);
            $order->save();

            if ($order->payment_status === PaymentStatus::Paid && $order->isOpen()) {
                $this->close($order, $user);
            }

            return $payment;
        });
    }

    /** Clôture la commande (servie), libère la table et sort les articles du stock. */
    public function close(Order $order, User $user): Order
    {
        $this->ensureOpen($order);

        if (! $order->items()->exists()) {
            throw ValidationException::withMessages(['order' => 'Impossible de clôturer une commande vide.']);
        }

        return DB::transaction(function () use ($order, $user) {
            foreach ($order->items()->with('product')->get() as $item) {
                if ($item->product) {
                    $this->stock->move($item->product, StockMovementType::Sale, -(float) $item->quantity, $user, $order, 'Vente '.$order->reference());
                }
            }

            $order->forceFill(['status' => OrderStatus::Closed, 'closed_at' => now()])->save();

            return $order;
        });
    }

    public function cancel(Order $order, User $user, ?string $reason = null): Order
    {
        if ($order->status === OrderStatus::Cancelled) {
            return $order;
        }
        if ($order->payments()->exists()) {
            throw ValidationException::withMessages(['order' => 'Une commande ayant reçu un paiement ne peut pas être annulée.']);
        }

        return DB::transaction(function () use ($order, $user, $reason) {
            if ($order->status === OrderStatus::Closed) {
                foreach ($order->items()->with('product')->get() as $item) {
                    if ($item->product) {
                        $this->stock->move($item->product, StockMovementType::Return, (float) $item->quantity, $user, $order, 'Annulation '.$order->reference());
                    }
                }
            }

            // Les bons encore en cuisine sont arrêtés.
            $order->kitchenTickets()->whereIn('status', [KitchenStatus::Pending, KitchenStatus::Preparing])
                ->update(['status' => KitchenStatus::Rejected, 'reject_reason' => 'Commande annulée', 'updated_at' => now()]);

            $order->forceFill([
                'status' => OrderStatus::Cancelled,
                'closed_at' => now(),
                'notes' => trim(($order->notes ? $order->notes."\n" : '').($reason ? 'Annulée : '.$reason : 'Annulée')),
            ])->save();

            return $order;
        });
    }

    public function openCashSession(User $user, float $openingFloat): CashSession
    {
        if ($existing = $user->openCashSession()) {
            return $existing;
        }

        return CashSession::create([
            'establishment_id' => $user->establishment_id,
            'user_id' => $user->id,
            'opening_float' => max(0, $openingFloat),
            'opened_at' => now(),
        ]);
    }

    public function closeCashSession(CashSession $session, float $counted, ?string $notes = null): CashSession
    {
        $expected = round($session->computeExpectedCash(), 2);

        $session->update([
            'expected_cash' => $expected,
            'counted_cash' => $counted,
            'difference' => round($counted - $expected, 2),
            'notes' => $notes,
            'closed_at' => now(),
        ]);

        return $session;
    }

    private function paymentStatusFor(Order $order): PaymentStatus
    {
        $paid = (float) $order->amount_paid;

        return match (true) {
            $paid <= 0 => PaymentStatus::Unpaid,
            $paid + 0.001 >= (float) $order->total && (float) $order->total > 0 => PaymentStatus::Paid,
            default => PaymentStatus::Partial,
        };
    }

    private function ensureOpen(Order $order): void
    {
        if (! $order->isOpen()) {
            throw ValidationException::withMessages(['order' => 'Cette commande n\'est plus modifiable.']);
        }
    }
}
