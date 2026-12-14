<?php

namespace App\Livewire\Pos;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Commandes du jour')]
class MyOrders extends Component
{
    #[Url]
    public string $status = 'open';

    public function render()
    {
        $user = auth()->user();

        $orders = Order::with(['table.room', 'user'])
            ->whereDate('created_at', today())
            ->when(! $user->hasRole(Role::Manager), fn ($q) => $q->where('user_id', $user->id))
            ->when($this->status !== 'all', fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->get();

        return view('livewire.pos.my-orders', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
        ]);
    }
}
