<?php

namespace App\Livewire\Pos;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Room;
use App\Services\KitchenService;
use App\Services\OrderService;
use App\Support\ScanCode;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.pos')]
#[Title('Caisse')]
class Terminal extends Component
{
    #[Url(as: 'commande')]
    public ?int $orderId = null;

    public ?int $categoryId = null;

    /** Panneau de droite : panier, commandes en cours ou tables. */
    public string $panel = 'cart';

    /** Filtre de zone dans le panneau des tables (null : toutes). */
    public ?int $zoneId = null;

    /** Pré-rempli depuis la recherche globale (?recherche=…). */
    #[Url(as: 'recherche', except: '')]
    public string $search = '';

    public string $payMethod = 'cash';

    public ?string $payAmount = null;

    public ?string $payReference = null;

    /** Devise du montant saisi : principale ou secondaire (ex. USD). */
    public string $payCurrency = 'main';

    public ?string $discount = null;

    public ?int $paidOrderId = null;

    public ?string $lastChange = null;

    public function mount(): void
    {
        if ($this->orderId && ! Order::whereKey($this->orderId)->exists()) {
            $this->orderId = null;
        }
    }

    #[Computed]
    public function order(): ?Order
    {
        return $this->orderId
            ? Order::with(['items' => fn ($q) => $q->orderBy('id')->with('product.category'), 'table.room', 'payments', 'waiter', 'kitchenTickets'])->find($this->orderId)
            : null;
    }

    #[Computed]
    public function categories()
    {
        return Category::orderBy('position')->orderBy('name')->get();
    }

    #[Computed]
    public function products()
    {
        return Product::active()
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('sku', 'like', '%'.$this->search.'%')))
            ->with('category')
            ->orderBy('name')
            ->get();
    }

    /** Zones ouvertes, avec leurs tables actives, la commande en cours et le personnel affecté. */
    #[Computed]
    public function rooms()
    {
        return Room::where('is_active', true)
            ->with([
                'tables' => fn ($q) => $q->where('is_active', true)->with('openOrder'),
                'assignments' => fn ($q) => $q->where('is_active', true)->with('user'),
            ])
            ->orderBy('position')->orderBy('id')->get();
    }

    /** Toutes les commandes ouvertes (tables et à emporter). */
    #[Computed]
    public function openOrders()
    {
        return Order::where('status', OrderStatus::Open)
            ->with(['table.room', 'user', 'waiter', 'kitchenTickets'])
            ->withCount('items')
            ->latest()
            ->get();
    }

    #[Computed]
    public function openTakeaways()
    {
        return $this->openOrders->whereNull('dining_table_id');
    }

    /** Disponibilité de la salle : tables et places libres. */
    #[Computed]
    public function availability(): array
    {
        $tables = $this->rooms->flatMap->tables;
        $free = $tables->filter(fn ($t) => ! $t->openOrder);

        return [
            'tables' => $tables->count(),
            'freeTables' => $free->count(),
            'seats' => $tables->sum('seats'),
            'freeSeats' => $free->sum('seats'),
        ];
    }

    /** Personnel affecté à la zone de la commande en cours. */
    #[Computed]
    public function zoneStaff()
    {
        $roomId = $this->order?->table?->room_id;

        return $roomId ? optional($this->rooms->firstWhere('id', $roomId))->assignments ?? collect() : collect();
    }

    public function showPanel(string $panel): void
    {
        $this->panel = in_array($panel, ['cart', 'orders', 'kitchen', 'tables'], true) ? $panel : 'cart';
    }

    public function setZone(?int $zoneId): void
    {
        $this->zoneId = $zoneId;
    }

    /** Nombre de couverts de la commande. */
    public function setGuests(int $guests): void
    {
        if (! $this->order) {
            return;
        }
        $this->order->update(['guests' => max(1, min(99, $guests))]);
        unset($this->order);
    }

    #[Computed]
    public function cashSession()
    {
        return auth()->user()->openCashSession();
    }

    public function selectTable(int $tableId, OrderService $orders): void
    {
        $table = DiningTable::findOrFail($tableId);
        $this->orderId = $orders->open(auth()->user(), $table)->id;
        $this->resetPayment();
        $this->panel = 'cart';
    }

    public function newTakeaway(OrderService $orders): void
    {
        $this->orderId = $orders->open(auth()->user(), null, OrderType::Takeaway)->id;
        $this->resetPayment();
        $this->panel = 'cart';
    }

    public function loadOrder(int $id): void
    {
        $this->orderId = Order::where('status', OrderStatus::Open)->findOrFail($id)->id;
        $this->resetPayment();
        $this->panel = 'cart';
    }

    /** Bons de cuisine du jour encore en cours, puis les derniers terminés. */
    #[Computed]
    public function kitchenTickets()
    {
        return KitchenTicket::with(['order.table.room', 'waiter', 'items'])
            ->where(fn ($q) => $q->whereIn('status', KitchenStatus::active())->orWhere('updated_at', '>=', now()->subHour()))
            ->whereDate('created_at', today())
            ->orderByRaw("CASE status WHEN 'ready' THEN 0 WHEN 'pending' THEN 1 WHEN 'preparing' THEN 2 ELSE 3 END")
            ->latest('id')
            ->limit(40)
            ->get();
    }

    /** Articles « cuisine » de la commande pas encore envoyés. */
    #[Computed]
    public function unsentKitchen(): float
    {
        return $this->order
            ? (float) $this->order->items->filter(fn ($i) => $i->product?->category?->sends_to_kitchen)->sum(fn ($i) => $i->unsentQuantity())
            : 0;
    }

    /** Code lu par une douchette, un QR code ou la caméra : l'article correspondant va au panier. */
    public function scan(string $code, OrderService $orders): void
    {
        $product = ScanCode::findProduct($code);
        $this->search = '';

        if (! $product) {
            Flux::toast('Aucun article ne correspond au code « '.ScanCode::normalize($code).' ».', variant: 'danger');

            return;
        }

        $this->addProduct($product->id, $orders);
        $this->panel = 'cart';
        Flux::toast($product->name.' ajouté au panier.', variant: 'success', duration: 1500);
    }

    /** Envoie en cuisine les articles « cuisine » pas encore envoyés. */
    public function sendToKitchen(KitchenService $kitchen): void
    {
        if (! $this->order) {
            return;
        }
        $ticket = null;
        $this->guard(function () use ($kitchen, &$ticket) {
            $ticket = $kitchen->send($this->order, auth()->user());
        });
        unset($this->kitchenTickets, $this->unsentKitchen);

        $ticket
            ? Flux::toast($ticket->reference().' envoyé en cuisine.', variant: 'success')
            : Flux::toast('Rien de nouveau à envoyer en cuisine.');
    }

    /** Le plat prêt a été servi. */
    public function markServed(int $ticketId, KitchenService $kitchen): void
    {
        $this->guard(fn () => $kitchen->served(KitchenTicket::findOrFail($ticketId), auth()->user()));
        unset($this->kitchenTickets);
    }

    public function addProduct(int $productId, OrderService $orders): void
    {
        if (! $this->order) {
            $this->newTakeaway($orders);
            unset($this->order);
        }

        $this->guard(fn () => $orders->addProduct($this->order, Product::findOrFail($productId)));
    }

    public function increment(int $itemId, OrderService $orders): void
    {
        $item = $this->item($itemId);
        $this->guard(fn () => $orders->setQuantity($item, (float) $item->quantity + 1));
    }

    public function decrement(int $itemId, OrderService $orders): void
    {
        $item = $this->item($itemId);
        $this->guard(fn () => $orders->setQuantity($item, (float) $item->quantity - 1));
    }

    public function removeItem(int $itemId, OrderService $orders): void
    {
        $this->guard(fn () => $orders->setQuantity($this->item($itemId), 0));
    }

    /** Refuse l'action si la permission manque (Paramètres › Utilisateurs & permissions). */
    private function denied(Permission $permission): bool
    {
        if (auth()->user()->hasPermission($permission)) {
            return false;
        }
        Flux::toast('Vous n\'avez pas la permission : '.mb_strtolower($permission->label()).'.', variant: 'danger');

        return true;
    }

    /** L'encaissement en devise secondaire est possible pour cet utilisateur. */
    public function canPayInSecondary(): bool
    {
        $e = auth()->user()->establishment;

        return $e->accept_secondary_payments && $e->hasSecondaryCurrency() && auth()->user()->hasPermission(Permission::PosForeignCurrency);
    }

    public function applyDiscount(OrderService $orders): void
    {
        if ($this->denied(Permission::PosDiscount)) {
            Flux::modal('discount')->close();

            return;
        }
        $this->validate(['discount' => ['nullable', 'numeric', 'min:0']]);
        $this->guard(fn () => $orders->setDiscount($this->order, (float) $this->discount));
        Flux::modal('discount')->close();
    }

    public function openPayment(): void
    {
        if (! $this->order || $this->order->items->isEmpty()) {
            Flux::toast('Ajoutez des articles avant d\'encaisser.', variant: 'warning');

            return;
        }
        if (! $this->cashSession) {
            Flux::toast('Ouvrez une session de caisse avant d\'encaisser.', variant: 'warning');

            return;
        }
        // Les plats pas encore partis en cuisine y sont envoyés avant l'encaissement.
        if ($this->unsentKitchen > 0) {
            app(KitchenService::class)->send($this->order, auth()->user());
            unset($this->order, $this->unsentKitchen, $this->kitchenTickets);
        }
        $this->payMethod = 'cash';
        $this->payCurrency = 'main';
        $this->payAmount = (string) $this->order->balance();
        $this->payReference = null;
        Flux::modal('payment')->show();
    }

    public function updatedPayCurrency(): void
    {
        $e = auth()->user()->establishment;
        $balance = $this->order?->balance() ?? 0;
        $this->payAmount = $this->payCurrency === 'secondary' && $e->hasSecondaryCurrency()
            ? (string) (ceil($e->toSecondary($balance) * 100) / 100)
            : (string) $balance;
    }

    public function setTendered(float $amount): void
    {
        $this->payAmount = (string) $amount;
    }

    public function pay(OrderService $orders): void
    {
        $this->validate([
            'payMethod' => ['required', 'in:'.implode(',', array_column(PaymentMethod::cases(), 'value'))],
            'payAmount' => ['required', 'numeric', 'gt:0'],
            'payReference' => ['nullable', 'string', 'max:100'],
        ], [], ['payAmount' => 'montant', 'payMethod' => 'moyen de paiement']);

        if (! $this->cashSession) {
            throw ValidationException::withMessages(['payAmount' => 'Aucune session de caisse ouverte.']);
        }

        $order = $this->order;
        $amount = (float) $this->payAmount;
        $foreign = null;

        if ($this->payCurrency === 'secondary') {
            if (! $this->canPayInSecondary()) {
                throw ValidationException::withMessages(['payAmount' => 'L\'encaissement en devise secondaire n\'est pas autorisé.']);
            }
            $e = auth()->user()->establishment;
            $foreign = ['currency' => $e->secondary_currency, 'foreign_amount' => $amount, 'exchange_rate' => (float) $e->exchange_rate];
            $amount = $e->fromSecondary($amount);
        }

        $payment = $orders->pay($order, auth()->user(), PaymentMethod::from($this->payMethod), $amount, $this->payReference, $foreign);
        $order->refresh();
        unset($this->order);

        Flux::modal('payment')->close();

        if ($order->status === OrderStatus::Closed) {
            $this->paidOrderId = $order->id;
            $this->lastChange = (float) $payment->change > 0 ? money($payment->change) : null;
            $this->orderId = null;
            Flux::modal('paid')->show();
        } else {
            Flux::toast('Paiement partiel enregistré. Reste à payer : '.money($order->balance()), variant: 'success');
        }
    }

    /** Clôture la commande avec un solde impayé (paiement ultérieur). */
    public function closeOnAccount(OrderService $orders): void
    {
        if ($this->denied(Permission::PosOnAccount)) {
            return;
        }
        $this->guard(function () use ($orders) {
            $orders->close($this->order, auth()->user());
            Flux::toast('Commande '.$this->order->reference().' clôturée avec un solde de '.money($this->order->balance()).'.', variant: 'warning');
            $this->orderId = null;
        });
    }

    public function cancelOrder(OrderService $orders): void
    {
        if ($this->denied(Permission::PosCancel)) {
            Flux::modal('cancel-order')->close();

            return;
        }
        $this->guard(function () use ($orders) {
            $orders->cancel($this->order, auth()->user(), 'Annulée en caisse');
            Flux::toast('Commande annulée.');
            $this->orderId = null;
        });
        Flux::modal('cancel-order')->close();
    }

    public function clearOrder(): void
    {
        $this->orderId = null;
    }

    private function item(int $itemId): OrderItem
    {
        return OrderItem::where('order_id', $this->orderId)->findOrFail($itemId);
    }

    private function guard(callable $callback): void
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            Flux::toast(collect($e->errors())->flatten()->first(), variant: 'danger');
        }
        unset($this->order);
    }

    private function resetPayment(): void
    {
        $this->payAmount = null;
        $this->payReference = null;
        $this->payCurrency = 'main';
        $this->discount = null;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.pos.terminal', [
            'methods' => PaymentMethod::cases(),
        ]);
    }
}
