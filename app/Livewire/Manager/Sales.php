<?php

namespace App\Livewire\Manager;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Ventes')]
class Sales extends Component
{
    use WithPagination;

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $payment = '';

    #[Url]
    public string $cashier = '';

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: now()->toDateString();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function filters(): array
    {
        return array_filter([
            'from' => $this->from, 'to' => $this->to, 'status' => $this->status,
            'payment' => $this->payment, 'cashier' => $this->cashier, 'search' => $this->search,
        ]);
    }

    public static function query(array $f)
    {
        return Order::query()
            ->with(['table.room', 'user', 'waiter'])
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['payment'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
            ->when($f['cashier'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('user_id', $v)->orWhere('waiter_id', $v)))
            ->when($f['search'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('number', (int) preg_replace('/\D/', '', $v) ?: -1)
                ->orWhere('customer_name', 'like', "%$v%")));
    }

    public function render()
    {
        $base = self::query($this->filters());
        $totals = (clone $base)->where('status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(total),0) as total, COALESCE(SUM(amount_paid),0) as paid')->first();

        return view('livewire.manager.sales', [
            'orders' => $base->latest()->paginate(20),
            'totals' => $totals,
            'statuses' => OrderStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
            'cashiers' => User::where('establishment_id', auth()->user()->establishment_id)->orderBy('name')->get(),
        ]);
    }
}
