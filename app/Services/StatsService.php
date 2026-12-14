<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Statistiques de ventes. Une vente est une commande clôturée (hors annulations),
 * datée de sa clôture. Les requêtes restent compatibles SQLite et MySQL.
 */
class StatsService
{
    private function closed()
    {
        return Order::query()->where('status', OrderStatus::Closed->value);
    }

    /** @return array{revenue: float, orders: int, average: float, collected: float, unpaid: float, discount: float} */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $row = $this->closed()
            ->whereBetween('closed_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(total),0) as revenue, COALESCE(SUM(discount),0) as discount')
            ->first();

        $collected = (float) Payment::whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->sum('amount');
        $unpaid = (float) Order::where('status', '!=', OrderStatus::Cancelled->value)
            ->where('payment_status', '!=', PaymentStatus::Paid->value)
            ->sum(DB::raw('total - amount_paid'));

        $orders = (int) $row->c;

        return [
            'revenue' => (float) $row->revenue,
            'orders' => $orders,
            'average' => $orders ? (float) $row->revenue / $orders : 0,
            'collected' => $collected,
            'unpaid' => $unpaid,
            'discount' => (float) $row->discount,
        ];
    }

    /** Chiffre d'affaires et nombre de commandes par jour (jours vides inclus). */
    public function daily(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = $this->closed()
            ->whereBetween('closed_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('DATE(closed_at) as d, SUM(total) as revenue, COUNT(*) as c')
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $out = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            $key = $day->format('Y-m-d');
            $out[] = [
                'date' => $key,
                'label' => $day->translatedFormat('D d/m'),
                'revenue' => (float) ($rows[$key]->revenue ?? 0),
                'orders' => (int) ($rows[$key]->c ?? 0),
            ];
        }

        return $out;
    }

    /** Ventes par trimestre pour une année : [T1..T4] => montant. */
    public function quarterly(int $year): array
    {
        $rows = $this->closed()
            ->whereBetween('closed_at', [CarbonImmutable::create($year)->startOfYear(), CarbonImmutable::create($year)->endOfYear()])
            ->selectRaw('DATE(closed_at) as d, SUM(total) as revenue, COUNT(*) as c')
            ->groupBy('d')
            ->get();

        $quarters = array_fill(1, 4, ['revenue' => 0.0, 'orders' => 0]);
        foreach ($rows as $row) {
            $q = (int) ceil(((int) substr($row->d, 5, 2)) / 3);
            $quarters[$q]['revenue'] += (float) $row->revenue;
            $quarters[$q]['orders'] += (int) $row->c;
        }

        return $quarters;
    }

    public function byPaymentMethod(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Payment::whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('method, SUM(amount) as total, COUNT(*) as c')
            ->groupBy('method')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->method->value => ['label' => $r->method->label(), 'total' => (float) $r->total, 'count' => (int) $r->c]])
            ->all();
    }

    public function topProducts(CarbonImmutable $from, CarbonImmutable $to, int $limit = 10)
    {
        $orderIds = $this->closed()->whereBetween('closed_at', [$from->startOfDay(), $to->endOfDay()])->select('id');

        return OrderItem::whereIn('order_id', $orderIds)
            ->selectRaw('name, SUM(quantity) as qty, SUM(total) as revenue')
            ->groupBy('name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();
    }

    public function byCashier(CarbonImmutable $from, CarbonImmutable $to)
    {
        return $this->closed()
            ->whereBetween('closed_at', [$from->startOfDay(), $to->endOfDay()])
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->selectRaw('users.name as name, COUNT(orders.id) as c, SUM(orders.total) as revenue')
            ->groupBy('users.name')
            ->orderByDesc('revenue')
            ->get();
    }
}
