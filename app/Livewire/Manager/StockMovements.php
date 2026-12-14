<?php

namespace App\Livewire\Manager;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Mouvements de stock')]
class StockMovements extends Component
{
    use WithPagination;

    #[Url] public string $from = '';
    #[Url] public string $to = '';
    #[Url] public string $type = '';
    #[Url] public string $product = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->subDays(30)->toDateString();
        $this->to = $this->to ?: now()->toDateString();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function filters(): array
    {
        return array_filter(['from' => $this->from, 'to' => $this->to, 'type' => $this->type, 'product' => $this->product]);
    }

    public static function query(array $f)
    {
        return StockMovement::with(['product', 'user', 'order'])
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($f['product'] ?? null, fn ($q, $v) => $q->where('product_id', $v));
    }

    public function render()
    {
        return view('livewire.manager.stock-movements', [
            'movements' => self::query($this->filters())->latest('id')->paginate(30),
            'types' => StockMovementType::cases(),
            'products' => Product::where('track_stock', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
