<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Livewire\Manager\Payments;
use App\Livewire\Manager\Sales;
use App\Livewire\Manager\StockMovements;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Documents imprimables : reçus, bons, justificatifs, clôtures et rapports.
 * Format choisi par ?format=58|80|a4 ; ?auto=1 lance l'impression à l'ouverture.
 */
class PrintController extends Controller
{
    private function format(Request $request, string $default): string
    {
        $format = (string) $request->query('format', $default);

        return in_array($format, ['58', '80', 'a4'], true) ? $format : $default;
    }

    private function render(Request $request, string $view, string $defaultFormat, string $title, array $data = [])
    {
        $establishment = $request->user()->establishment;

        return view('print.'.$view, $data + [
            'format' => $this->format($request, $defaultFormat),
            'establishment' => $establishment,
            'title' => $title,
            'auto' => $request->boolean('auto'),
        ]);
    }

    private function period(Request $request): array
    {
        $from = CarbonImmutable::parse($request->query('from', now()->startOfMonth()->toDateString()));
        $to = CarbonImmutable::parse($request->query('to', now()->toDateString()));

        return [$from->min($to), $to->max($from)];
    }

    public function receipt(Request $request, Order $order)
    {
        $order->load(['items', 'payments', 'table.room', 'user']);

        return $this->render($request, 'receipt', $request->user()->establishment->receipt_format ?: '80', 'Reçu '.$order->reference(), [
            'order' => $order,
            'document' => 'receipt',
        ]);
    }

    /** Facture d'une vente clôturée (numérotation et mentions réglées dans les paramètres). */
    public function invoice(Request $request, Order $order)
    {
        abort_if($order->status === OrderStatus::Cancelled, 404, 'Une commande annulée ne peut pas être facturée.');
        $order->load(['items', 'payments', 'table.room', 'user']);

        return $this->render($request, 'receipt', 'a4', 'Facture N° '.$order->invoiceNumber(), [
            'order' => $order,
            'document' => 'invoice',
        ]);
    }

    /** Devis d'une commande (avant paiement), valable N jours. */
    public function quote(Request $request, Order $order)
    {
        abort_if($order->status === OrderStatus::Cancelled, 404, 'Une commande annulée ne peut pas faire l\'objet d\'un devis.');
        $order->load(['items', 'table.room', 'user']);
        $days = (int) $request->user()->establishment->invoiceSetting('quote_validity_days');

        return $this->render($request, 'receipt', 'a4', 'Devis N° '.$order->quoteNumber(), [
            'order' => $order,
            'document' => 'quote',
            'validUntil' => now()->addDays(max(1, $days)),
        ]);
    }

    public function order(Request $request, Order $order)
    {
        $order->load(['items', 'table.room', 'user']);

        return $this->render($request, 'order', '80', 'Bon de commande '.$order->reference(), compact('order'));
    }

    public function payment(Request $request, Payment $payment)
    {
        $payment->load(['order.table.room', 'user']);

        return $this->render($request, 'payment', '80', 'Justificatif '.$payment->reference(), compact('payment'));
    }

    public function cashSession(Request $request, CashSession $cashSession)
    {
        $user = $request->user();
        abort_unless($user->hasRole(Role::Manager) || $cashSession->user_id === $user->id, 403);

        $cashSession->load(['user', 'payments.order']);

        return $this->render($request, 'cash-session', '80', 'Clôture de caisse', [
            'session' => $cashSession,
            'totals' => $cashSession->totalsByMethod(),
            'expected' => $cashSession->closed_at ? (float) $cashSession->expected_cash : $cashSession->computeExpectedCash(),
            'methods' => PaymentMethod::cases(),
            'ordersCount' => $cashSession->payments->pluck('order_id')->unique()->count(),
            'changeGiven' => (float) $cashSession->payments->sum('change'),
        ]);
    }

    public function sales(Request $request)
    {
        $filters = $request->only(['from', 'to', 'status', 'payment', 'cashier', 'search']);
        $filters['from'] ??= now()->startOfMonth()->toDateString();
        $filters['to'] ??= now()->toDateString();

        $orders = Sales::query($filters)->oldest()->get();
        $valid = $orders->where('status', '!=', OrderStatus::Cancelled);

        return $this->render($request, 'sales', 'a4', 'Journal des ventes', [
            'orders' => $orders,
            'filters' => $filters,
            'total' => (float) $valid->sum('total'),
            'paid' => (float) $valid->sum('amount_paid'),
            'count' => $valid->count(),
            'cancelled' => $orders->where('status', OrderStatus::Cancelled)->count(),
        ]);
    }

    public function payments(Request $request)
    {
        $filters = $request->only(['from', 'to', 'method']);
        $filters['from'] ??= now()->startOfMonth()->toDateString();
        $filters['to'] ??= now()->toDateString();

        $payments = Payments::query($filters)->oldest()->get();

        return $this->render($request, 'payments', 'a4', 'Journal des paiements', [
            'payments' => $payments,
            'filters' => $filters,
            'byMethod' => $payments->groupBy(fn ($p) => $p->method->value)->map(fn ($g) => ['label' => $g->first()->method->label(), 'total' => (float) $g->sum('amount'), 'count' => $g->count()]),
            'total' => (float) $payments->sum('amount'),
        ]);
    }

    public function inventory(Request $request)
    {
        $products = Product::with('category')->where('is_active', true)->orderBy('category_id')->orderBy('name')->get();

        return $this->render($request, 'inventory', 'a4', $request->boolean('sheet') ? 'Fiche de comptage d\'inventaire' : 'État du stock', [
            'products' => $products,
            'sheet' => $request->boolean('sheet'),
            'costValue' => $products->where('track_stock', true)->sum(fn ($p) => (float) $p->stock_quantity * (float) $p->cost),
            'retailValue' => $products->where('track_stock', true)->sum(fn ($p) => (float) $p->stock_quantity * (float) $p->price),
        ]);
    }

    public function movements(Request $request)
    {
        $filters = $request->only(['from', 'to', 'type', 'product']);
        $filters['from'] ??= now()->subDays(30)->toDateString();
        $filters['to'] ??= now()->toDateString();

        return $this->render($request, 'movements', 'a4', 'Mouvements de stock', [
            'movements' => StockMovements::query($filters)->oldest('id')->get(),
            'filters' => $filters,
        ]);
    }

    public function stats(Request $request, StatsService $stats)
    {
        [$from, $to] = $this->period($request);

        return $this->render($request, 'stats', 'a4', 'Statistiques de ventes', [
            'from' => $from,
            'to' => $to,
            'summary' => $stats->summary($from, $to),
            'daily' => $stats->daily($from, $to),
            'quarters' => $stats->quarterly($to->year),
            'methods' => $stats->byPaymentMethod($from, $to),
            'top' => $stats->topProducts($from, $to, 15),
            'cashiers' => $stats->byCashier($from, $to),
        ]);
    }
}
