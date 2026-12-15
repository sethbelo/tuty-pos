<?php

namespace App\Livewire\Manager;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Services\OrderService;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class OrderShow extends Component
{
    public Order $order;

    public string $payMethod = 'cash';

    public ?string $payAmount = null;

    public ?string $payReference = null;

    public ?string $cancelReason = null;

    public function mount(Order $order): void
    {
        $this->order = $order;
        $this->payAmount = (string) $order->balance();
    }

    public function pay(OrderService $orders): void
    {
        $this->validate([
            'payMethod' => ['required', 'in:'.implode(',', array_column(PaymentMethod::cases(), 'value'))],
            'payAmount' => ['required', 'numeric', 'gt:0'],
            'payReference' => ['nullable', 'string', 'max:100'],
        ], [], ['payAmount' => 'montant']);

        $orders->pay($this->order, auth()->user(), PaymentMethod::from($this->payMethod), (float) $this->payAmount, $this->payReference);
        $this->order->refresh();
        $this->payAmount = (string) $this->order->balance();
        $this->payReference = null;
        Flux::modal('pay')->close();
        Flux::toast('Paiement enregistré.', variant: 'success');
    }

    public function cancel(OrderService $orders): void
    {
        $this->authorize('pos.cancel');
        try {
            $orders->cancel($this->order, auth()->user(), $this->cancelReason);
            Flux::toast('Commande annulée.', variant: 'success');
        } catch (ValidationException $e) {
            Flux::toast(collect($e->errors())->flatten()->first(), variant: 'danger');
        }
        $this->order->refresh();
        Flux::modal('cancel')->close();
    }

    public function render()
    {
        $this->order->load(['items', 'payments.user', 'table.room', 'user', 'cashSession']);

        return view('livewire.manager.order-show', ['methods' => PaymentMethod::cases()])
            ->title('Commande '.$this->order->reference());
    }
}
