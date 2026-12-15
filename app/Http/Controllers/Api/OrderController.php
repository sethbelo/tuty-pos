<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\KitchenService;
use App\Services\OrderService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Commandes de la caisse mobile : mêmes règles que la caisse web
 * (OrderService, KitchenService, permissions de l'établissement).
 */
class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    /** ?scope=open : commandes en cours ; ?scope=today : ventes du jour (les siennes, toutes pour un gérant). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $scope = $request->query('scope', 'open');
        $user = $request->user();

        $orders = Order::with(['table.room', 'user', 'waiter'])->withCount('items')
            ->when($scope === 'open', fn ($q) => $q->where('status', OrderStatus::Open))
            ->when($scope !== 'open', fn ($q) => $q->whereDate('created_at', today())
                ->when(! $user->hasRole(Role::Manager), fn ($q) => $q->where('user_id', $user->id)))
            ->latest('id')
            ->limit(200)
            ->get();

        return OrderResource::collection($orders);
    }

    /** Ouvre une commande pour une table (ou reprend celle en cours), ou une vente à emporter. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['table_id' => ['nullable', 'integer']]);
        $table = isset($data['table_id']) ? DiningTable::where('is_active', true)->findOrFail($data['table_id']) : null;

        $order = $this->orders->open($request->user(), $table, $table ? null : OrderType::Takeaway);

        return $this->present($order, $order->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Order $order): JsonResponse
    {
        return $this->present($order);
    }

    public function addItem(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'numeric', 'gt:0', 'max:9999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $this->orders->addProduct($order, $product, (float) ($data['quantity'] ?? 1), $data['notes'] ?? null);

        return $this->present($order);
    }

    public function updateItem(Request $request, Order $order, OrderItem $item): JsonResponse
    {
        abort_unless($item->order_id === $order->id, 404);
        $data = $request->validate(['quantity' => ['required', 'numeric', 'min:0', 'max:9999']]);
        $this->orders->setQuantity($item, (float) $data['quantity']);

        return $this->present($order);
    }

    public function removeItem(Order $order, OrderItem $item): JsonResponse
    {
        abort_unless($item->order_id === $order->id, 404);
        $this->orders->setQuantity($item, 0);

        return $this->present($order);
    }

    public function guests(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['guests' => ['required', 'integer', 'min:1', 'max:99']]);
        abort_unless($order->isOpen(), 422, 'Cette commande n\'est plus modifiable.');
        $order->update(['guests' => $data['guests']]);

        return $this->present($order);
    }

    public function discount(Request $request, Order $order): JsonResponse
    {
        $this->authorizePermission($request, Permission::PosDiscount);
        $data = $request->validate(['discount' => ['required', 'numeric', 'min:0']]);
        $this->orders->setDiscount($order, (float) $data['discount']);

        return $this->present($order);
    }

    public function sendToKitchen(Request $request, Order $order, KitchenService $kitchen): JsonResponse
    {
        $ticket = $kitchen->send($order, $request->user());

        return $this->present($order, 200, [
            'message' => $ticket ? $ticket->reference().' envoyé en cuisine.' : 'Rien de nouveau à envoyer en cuisine.',
        ]);
    }

    /**
     * Encaisse. currency=secondary : montant saisi en devise secondaire.
     * Les plats pas encore partis en cuisine y sont envoyés d'abord, comme en caisse web.
     */
    public function pay(Request $request, Order $order, KitchenService $kitchen): JsonResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'reference' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', Rule::in(['main', 'secondary'])],
        ], [], ['amount' => 'montant', 'method' => 'moyen de paiement']);

        $user = $request->user();
        if (! $user->openCashSession()) {
            throw ValidationException::withMessages(['amount' => 'Ouvrez une session de caisse avant d\'encaisser.']);
        }

        $amount = (float) $data['amount'];
        $foreign = null;
        if (($data['currency'] ?? 'main') === 'secondary') {
            $e = $user->establishment;
            if (! $e->accept_secondary_payments || ! $e->hasSecondaryCurrency() || ! $user->hasPermission(Permission::PosForeignCurrency)) {
                throw ValidationException::withMessages(['amount' => 'L\'encaissement en devise secondaire n\'est pas autorisé.']);
            }
            $foreign = ['currency' => $e->secondary_currency, 'foreign_amount' => $amount, 'exchange_rate' => (float) $e->exchange_rate];
            $amount = $e->fromSecondary($amount);
        }

        if ($order->isOpen() && app(KitchenService::class)->pendingCount($order) > 0) {
            $kitchen->send($order, $user);
        }

        $payment = $this->orders->pay($order, $user, PaymentMethod::from($data['method']), $amount, $data['reference'] ?? null, $foreign);
        $order->refresh();

        return $this->present($order, 201, [
            'payment' => [
                'id' => $payment->id,
                'amount' => (float) $payment->amount,
                'change' => (float) $payment->change,
                'change_label' => Money::format($payment->change),
            ],
            'message' => $order->status === OrderStatus::Closed
                ? 'Commande '.$order->reference().' encaissée.'
                : 'Paiement partiel enregistré. Reste à payer : '.Money::format($order->balance()),
        ]);
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        $this->authorizePermission($request, Permission::PosCancel);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->orders->cancel($order, $request->user(), $data['reason'] ?? 'Annulée sur la caisse mobile');

        return $this->present($order);
    }

    private function authorizePermission(Request $request, Permission $permission): void
    {
        abort_unless($request->user()->hasPermission($permission), 403, 'Vous n\'avez pas la permission : '.mb_strtolower($permission->label()).'.');
    }

    private function present(Order $order, int $status = 200, array $meta = []): JsonResponse
    {
        $order->refresh()->load([
            'items' => fn ($q) => $q->orderBy('id')->with('product.category'),
            'table.room', 'payments', 'user', 'waiter', 'kitchenTickets',
        ]);

        return (new OrderResource($order))->additional(['meta' => (object) $meta])->response()->setStatusCode($status);
    }
}
