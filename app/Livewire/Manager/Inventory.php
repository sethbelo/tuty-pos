<?php

namespace App\Livewire\Manager;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Inventaire & stock')]
class Inventory extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public bool $lowOnly = false;

    // Formulaire produit
    public ?int $editingId = null;

    public string $name = '';

    public ?string $sku = null;

    public ?string $barcode = null;

    public ?string $category_id = null;

    public string $price = '';

    public string $cost = '0';

    public string $unit = 'unité';

    public bool $track_stock = true;

    public string $stock_quantity = '0';

    public string $alert_threshold = '0';

    public bool $is_active = true;

    // Mouvement de stock
    public ?int $movementProductId = null;

    public string $movementType = 'in';

    public string $movementQty = '';

    public ?string $movementReason = null;

    public function updated($property): void
    {
        if (in_array($property, ['search', 'category', 'lowOnly'])) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize('stock.manage');
        $this->resetForm();
        Flux::modal('product')->show();
    }

    public function edit(int $id): void
    {
        $this->authorize('stock.manage');
        $p = Product::findOrFail($id);
        $this->editingId = $p->id;
        $this->fill([
            'name' => $p->name, 'sku' => $p->sku, 'barcode' => $p->barcode, 'category_id' => $p->category_id ? (string) $p->category_id : null,
            'price' => (string) (float) $p->price, 'cost' => (string) (float) $p->cost, 'unit' => $p->unit,
            'track_stock' => $p->track_stock, 'stock_quantity' => (string) (float) $p->stock_quantity,
            'alert_threshold' => (string) (float) $p->alert_threshold, 'is_active' => $p->is_active,
        ]);
        $this->resetValidation();
        Flux::modal('product')->show();
    }

    public function save(StockService $stock): void
    {
        $this->authorize('stock.manage');
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:64'],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('products', 'barcode')->where('establishment_id', auth()->user()->establishment_id)->ignore($this->editingId)],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('establishment_id', auth()->user()->establishment_id)],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:20'],
            'track_stock' => ['boolean'],
            'stock_quantity' => ['nullable', 'numeric'],
            'alert_threshold' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ], [], ['barcode' => 'code-barres', 'name' => 'nom', 'price' => 'prix de vente', 'cost' => 'coût d\'achat', 'unit' => 'unité', 'category_id' => 'catégorie']);

        $data['category_id'] = $data['category_id'] ?: null;
        $data['cost'] = $data['cost'] ?: 0;
        $data['alert_threshold'] = $data['alert_threshold'] ?: 0;
        $initial = (float) ($data['stock_quantity'] ?? 0);
        unset($data['stock_quantity']);

        if ($this->editingId) {
            Product::findOrFail($this->editingId)->update($data);
            Flux::toast('Produit mis à jour.', variant: 'success');
        } else {
            $product = Product::create($data);
            if ($initial != 0.0) {
                $stock->move($product, StockMovementType::In, $initial, auth()->user(), null, 'Stock initial');
            }
            Flux::toast('Produit créé.', variant: 'success');
        }

        Flux::modal('product')->close();
        $this->resetForm();
    }

    public function openMovement(int $id, string $type = 'in'): void
    {
        $this->authorize('stock.manage');
        $this->movementProductId = Product::findOrFail($id)->id;
        $this->movementType = $type;
        $this->movementQty = $type === 'adjustment' ? (string) (float) Product::find($id)->stock_quantity : '';
        $this->movementReason = null;
        $this->resetValidation();
        Flux::modal('movement')->show();
    }

    public function saveMovement(StockService $stock): void
    {
        $this->authorize('stock.manage');
        $this->validate([
            'movementType' => ['required', 'in:in,out,adjustment'],
            'movementQty' => ['required', 'numeric', $this->movementType === 'adjustment' ? 'min:0' : 'gt:0'],
            'movementReason' => ['nullable', 'string', 'max:255'],
        ], [], ['movementQty' => 'quantité']);

        $product = Product::findOrFail($this->movementProductId);
        $qty = (float) $this->movementQty;

        match ($this->movementType) {
            'in' => $stock->move($product, StockMovementType::In, $qty, auth()->user(), null, $this->movementReason ?: 'Réception'),
            'out' => $stock->move($product, StockMovementType::Out, -$qty, auth()->user(), null, $this->movementReason ?: 'Perte / casse'),
            'adjustment' => $stock->setCounted($product, $qty, auth()->user(), $this->movementReason),
        };

        Flux::modal('movement')->close();
        Flux::toast('Stock de « '.$product->name.' » : '.qty($product->fresh()->stock_quantity).' '.$product->unit, variant: 'success');
    }

    public function delete(int $id): void
    {
        $this->authorize('stock.manage');
        $product = Product::findOrFail($id);
        $product->update(['is_active' => false]);
        Flux::toast('Produit désactivé (son historique est conservé).');
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'sku', 'barcode', 'category_id', 'price', 'cost', 'unit', 'track_stock', 'stock_quantity', 'alert_threshold', 'is_active']);
        $this->resetValidation();
    }

    public function render()
    {
        $query = Product::with('category')
            ->when($this->search, fn ($q, $v) => $q->where(fn ($q) => $q->where('name', 'like', "%$v%")->orWhere('sku', 'like', "%$v%")->orWhere('barcode', $v)))
            ->when($this->category, fn ($q, $v) => $q->where('category_id', $v))
            ->when($this->lowOnly, fn ($q) => $q->lowStock());

        $all = Product::where('track_stock', true)->where('is_active', true);

        return view('livewire.manager.inventory', [
            'products' => (clone $query)->orderByDesc('is_active')->orderBy('name')->paginate(25),
            'categories' => Category::orderBy('position')->orderBy('name')->get(),
            'stockValue' => (float) (clone $all)->selectRaw('COALESCE(SUM(stock_quantity * cost),0) as v')->value('v'),
            'retailValue' => (float) (clone $all)->selectRaw('COALESCE(SUM(stock_quantity * price),0) as v')->value('v'),
            'lowCount' => Product::active()->lowStock()->count(),
            'productCount' => Product::active()->count(),
            'movementProduct' => $this->movementProductId ? Product::find($this->movementProductId) : null,
        ]);
    }
}
