<?php

namespace App\Livewire\Service;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\Product;
use App\Models\Room;
use App\Services\KitchenService;
use App\Services\OrderService;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Écran des serveurs et serveuses : choisir une table, composer la commande,
 * l'envoyer (les plats partent directement en cuisine), puis suivre les bons
 * et être prévenu·e quand un plat est prêt.
 */
#[Layout('layouts.pos')]
#[Title('Service en salle')]
class Waiter extends Component
{
    #[Url(as: 'table', except: null)]
    public ?int $tableId = null;

    /** tables | menu | suivi */
    #[Url(as: 'vue', except: 'tables')]
    public string $view = 'tables';

    public ?int $categoryId = null;

    public string $search = '';

    /** Panier pas encore envoyé : clé => [product_id, name, price, qty, note, kitchen]. */
    public array $cart = [];

    /** Note pour la cuisine sur l'ensemble de l'envoi. */
    public string $kitchenNote = '';

    /** Bons prêts du serveur, pour les notifications côté navigateur. */
    public array $readyIds = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->canUseWaiterScreen(), 403, 'Écran réservé au service en salle.');
        if ($this->tableId && ! DiningTable::where('is_active', true)->whereKey($this->tableId)->exists()) {
            $this->tableId = null;
        }
        if (! $this->tableId && $this->view === 'menu') {
            $this->view = 'tables';
        }
    }

    /* ---------- Données ---------- */

    #[Computed]
    public function rooms()
    {
        $mine = $this->myRoomIds;

        return Room::where('is_active', true)
            ->with(['tables' => fn ($q) => $q->where('is_active', true)->with('openOrder.waiter'), 'assignments' => fn ($q) => $q->where('is_active', true)->with('user')])
            ->orderBy('position')->orderBy('id')->get()
            // Les zones de la personne connectée passent en premier.
            ->sortBy(fn ($room) => in_array($room->id, $mine, true) ? 0 : 1)->values();
    }

    /** Zones où la personne connectée est affectée. */
    #[Computed]
    public function myRoomIds(): array
    {
        return DB::table('zone_assignments')->where('user_id', auth()->id())->where('is_active', true)->pluck('room_id')->map(fn ($id) => (int) $id)->all();
    }

    #[Computed]
    public function table(): ?DiningTable
    {
        return $this->tableId ? DiningTable::with('room')->where('is_active', true)->find($this->tableId) : null;
    }

    #[Computed]
    public function order(): ?Order
    {
        return $this->table
            ? Order::where('dining_table_id', $this->table->id)->where('status', OrderStatus::Open)
                ->with(['items' => fn ($q) => $q->orderBy('id')->with('product.category'), 'kitchenTickets', 'waiter'])->latest('id')->first()
            : null;
    }

    #[Computed]
    public function categories()
    {
        return Category::whereHas('products', fn ($q) => $q->where('is_active', true))->orderBy('position')->orderBy('name')->get();
    }

    #[Computed]
    public function products()
    {
        return Product::with('category')->where('is_active', true)
            ->when($this->categoryId, fn ($q, $id) => $q->where('category_id', $id))
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%')->orWhere('sku', trim($this->search))->orWhere('barcode', trim($this->search))))
            ->orderBy('name')->limit(120)->get();
    }

    /** Bons du jour de la personne connectée. */
    #[Computed]
    public function myTickets()
    {
        return KitchenTicket::with(['order.table.room', 'waiter', 'items'])
            ->where('waiter_id', auth()->id())
            ->whereDate('created_at', today())
            ->orderByRaw("CASE status WHEN 'ready' THEN 0 WHEN 'preparing' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END")
            ->latest('id')->limit(50)->get();
    }

    public function cartCount(): float
    {
        return (float) collect($this->cart)->sum('qty');
    }

    public function cartTotal(): float
    {
        return (float) collect($this->cart)->sum(fn ($l) => $l['qty'] * $l['price']);
    }

    /* ---------- Actions ---------- */

    public function selectTable(int $id): void
    {
        $table = DiningTable::where('is_active', true)->findOrFail($id);
        if ($this->tableId !== $table->id && $this->cart !== []) {
            Flux::toast('Le panier non envoyé est conservé pour la table '.$table->name.'.');
        }
        $this->tableId = $table->id;
        $this->view = 'menu';
        unset($this->table, $this->order);
    }

    public function show(string $view): void
    {
        $this->view = in_array($view, ['tables', 'menu', 'suivi'], true) ? $view : 'tables';
        if ($this->view === 'menu' && ! $this->tableId) {
            $this->view = 'tables';
            Flux::toast('Choisissez d\'abord une table.', variant: 'warning');
        }
    }

    public function add(int $productId): void
    {
        $product = Product::with('category')->where('is_active', true)->findOrFail($productId);
        $key = 'p'.$product->id;
        if (isset($this->cart[$key])) {
            $this->cart[$key]['qty']++;
        } else {
            $this->cart[$key] = [
                'product_id' => $product->id, 'name' => $product->name, 'price' => (float) $product->price,
                'qty' => 1, 'note' => '', 'kitchen' => (bool) $product->category?->sends_to_kitchen,
            ];
        }
    }

    public function increment(string $key): void
    {
        if (isset($this->cart[$key])) {
            $this->cart[$key]['qty']++;
        }
    }

    public function decrement(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }
        $this->cart[$key]['qty']--;
        if ($this->cart[$key]['qty'] <= 0) {
            unset($this->cart[$key]);
        }
    }

    /** Une même recette avec une remarque différente devient une ligne à part. */
    public function split(string $key): void
    {
        if (! isset($this->cart[$key]) || $this->cart[$key]['qty'] < 2) {
            return;
        }
        $this->cart[$key]['qty']--;
        $this->cart[$key.'-'.substr(md5((string) microtime(true)), 0, 6)] = ['qty' => 1, 'note' => ''] + $this->cart[$key];
    }

    public function clearCart(): void
    {
        $this->reset('cart', 'kitchenNote');
    }

    /** Envoie la commande : articles ajoutés à la table, plats transmis à la cuisine. */
    public function send(OrderService $orders, KitchenService $kitchen): void
    {
        $this->validate([
            'cart' => ['required', 'array', 'min:1'],
            'cart.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'cart.*.note' => ['nullable', 'string', 'max:120'],
            'kitchenNote' => ['nullable', 'string', 'max:255'],
        ], ['cart.required' => 'Le panier est vide.', 'cart.min' => 'Le panier est vide.'], ['cart.*.note' => 'remarque', 'kitchenNote' => 'note']);

        $table = $this->table;
        if (! $table) {
            $this->view = 'tables';
            Flux::toast('Choisissez une table avant d\'envoyer.', variant: 'warning');

            return;
        }

        $user = auth()->user();
        try {
            [$order, $ticket] = DB::transaction(function () use ($orders, $kitchen, $table, $user) {
                $order = $orders->open($user, $table);
                if (! $order->waiter_id) {
                    $order->update(['waiter_id' => $user->id]);
                }
                foreach ($this->cart as $line) {
                    $product = Product::where('is_active', true)->findOrFail($line['product_id']);
                    $orders->addProduct($order, $product, (float) $line['qty'], $line['note'] ?: null);
                }

                return [$order, $kitchen->send($order->fresh(), $user, $this->kitchenNote ?: null)];
            });
        } catch (ValidationException $e) {
            Flux::toast(collect($e->errors())->flatten()->first(), variant: 'danger');

            return;
        }

        $count = $this->cartCount();
        $this->clearCart();
        unset($this->order, $this->myTickets, $this->rooms);

        Flux::toast(
            heading: 'Commande envoyée · table '.$table->name,
            text: $ticket
                ? qty($count).' article(s), dont '.$ticket->reference().' en attente de validation par la cuisine.'
                : qty($count).' article(s) ajouté(s), sans plat pour la cuisine.',
            variant: 'success',
        );
        $this->dispatch('order-sent');
    }

    public function markServed(int $ticketId, KitchenService $kitchen): void
    {
        try {
            $kitchen->served(KitchenTicket::findOrFail($ticketId), auth()->user());
        } catch (ValidationException $e) {
            Flux::toast(collect($e->errors())->flatten()->first(), variant: 'danger');
        }
        unset($this->myTickets);
    }

    public function render()
    {
        $this->readyIds = $this->myTickets->where('status', KitchenStatus::Ready)->pluck('id')->all();

        return view('livewire.service.waiter');
    }
}
