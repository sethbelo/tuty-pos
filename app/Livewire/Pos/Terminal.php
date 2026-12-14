<?php

namespace App\Livewire\Pos;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Room;
use App\Services\OrderService;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Caisse')]
class Terminal extends Component
{
    #[Url(as: 'commande')]
    public ?int $orderId = null;

    public ?int $categoryId = null;

    public string $search = '';

    public string $payMethod = 'cash';

    public ?string $payAmount = null;

    public ?string $payReference = null;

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
            ? Order::with(['items' => fn ($q) => $q->orderBy('id'), 'table.room', 'payments'])->find($this->orderId)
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

    #[Computed]
    public function rooms()
    {
        return Room::with(['tables' => fn ($q) => $q->where('is_active', true)->with('openOrder')])
            ->orderBy('position')->orderBy('name')->get();
    }

    #[Computed]
    public function openTakeaways()
    {
        return Order::where('status', OrderStatus::Open)->whereNull('dining_table_id')->latest()->get();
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
        Flux::modal('tables')->close();
    }

    public function newTakeaway(OrderService $orders): void
    {
        $this->orderId = $orders->open(auth()->user(), null, OrderType::Takeaway)->id;
        $this->resetPayment();
        Flux::modal('tables')->close();
    }

    public function loadOrder(int $id): void
    {
        $this->orderId = Order::where('status', OrderStatus::Open)->findOrFail($id)->id;
        $this->resetPayment();
        Flux::modal('tables')->close();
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

    public function applyDiscount(OrderService $orders): void
    {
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
        $this->payMethod = 'cash';
        $this->payAmount = (string) $this->order->balance();
        $this->payReference = null;
        Flux::modal('payment')->show();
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
        $payment = $orders->pay($order, auth()->user(), PaymentMethod::from($this->payMethod), (float) $this->payAmount, $this->payReference);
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
        $this->guard(function () use ($orders) {
            $orders->close($this->order, auth()->user());
            Flux::toast('Commande '.$this->order->reference().' clôturée avec un solde de '.money($this->order->balance()).'.', variant: 'warning');
            $this->orderId = null;
        });
    }

    public function cancelOrder(OrderService $orders): void
    {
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
