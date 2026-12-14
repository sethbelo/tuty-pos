<?php

namespace App\Livewire\Manager;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Paiements')]
class Payments extends Component
{
    use WithPagination;

    #[Url] public string $tab = 'payments';
    #[Url] public string $from = '';
    #[Url] public string $to = '';
    #[Url] public string $method = '';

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
        return array_filter(['from' => $this->from, 'to' => $this->to, 'method' => $this->method]);
    }

    public static function query(array $f)
    {
        return Payment::query()->with(['order', 'user'])
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->when($f['method'] ?? null, fn ($q, $v) => $q->where('method', $v));
    }

    public function render()
    {
        $base = self::query($this->filters());

        $byMethod = (clone $base)->selectRaw('method, SUM(amount) as total, COUNT(*) as c')->groupBy('method')->get()->keyBy(fn ($r) => $r->method->value);

        $outstanding = Order::with(['table.room', 'user'])
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereIn('payment_status', [PaymentStatus::Unpaid->value, PaymentStatus::Partial->value])
            ->latest();

        return view('livewire.manager.payments', [
            'payments' => $this->tab === 'payments' ? $base->latest()->paginate(25) : null,
            'outstanding' => $this->tab === 'outstanding' ? $outstanding->paginate(25) : null,
            'outstandingTotal' => (float) (clone $outstanding)->reorder()->selectRaw('COALESCE(SUM(total - amount_paid),0) as s')->value('s'),
            'outstandingCount' => (clone $outstanding)->reorder()->count(),
            'byMethod' => $byMethod,
            'total' => (float) $byMethod->sum('total'),
            'methods' => PaymentMethod::cases(),
        ]);
    }
}
