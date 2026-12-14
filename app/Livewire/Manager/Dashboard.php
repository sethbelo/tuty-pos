<?php

namespace App\Livewire\Manager;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Tableau de bord')]
class Dashboard extends Component
{
    #[Url]
    public int $days = 30;

    #[Url]
    public ?int $year = null;

    public function mount(): void
    {
        $this->year ??= (int) now()->year;
        $this->days = in_array($this->days, [7, 30, 90], true) ? $this->days : 30;
    }

    public function render(StatsService $stats)
    {
        $today = CarbonImmutable::today();
        $from = $today->subDays($this->days - 1);

        $daily = $stats->daily($from, $today);
        $quarters = $stats->quarterly($this->year);
        $previousQuarters = $stats->quarterly($this->year - 1);
        $methods = $stats->byPaymentMethod($from, $today);
        $top = $stats->topProducts($from, $today, 8);

        $charts = [
            'daily' => [
                'type' => 'bar',
                'data' => [
                    'labels' => array_column($daily, 'label'),
                    'datasets' => [
                        ['type' => 'bar', 'label' => 'Chiffre d\'affaires', 'data' => array_column($daily, 'revenue'), 'backgroundColor' => '#f97316', 'borderRadius' => 6, 'yAxisID' => 'y'],
                        ['type' => 'line', 'label' => 'Commandes', 'data' => array_column($daily, 'orders'), 'borderColor' => '#0ea5e9', 'backgroundColor' => '#0ea5e9', 'tension' => 0.35, 'yAxisID' => 'y1', 'pointRadius' => 2],
                    ],
                ],
                'options' => ['scales' => ['y' => ['beginAtZero' => true], 'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false]]]],
            ],
            'quarterly' => [
                'type' => 'bar',
                'data' => [
                    'labels' => ['T1', 'T2', 'T3', 'T4'],
                    'datasets' => [
                        ['label' => (string) ($this->year - 1), 'data' => array_values(array_column($previousQuarters, 'revenue')), 'backgroundColor' => '#d6d3d1', 'borderRadius' => 6],
                        ['label' => (string) $this->year, 'data' => array_values(array_column($quarters, 'revenue')), 'backgroundColor' => '#ea580c', 'borderRadius' => 6],
                    ],
                ],
                'options' => ['scales' => ['y' => ['beginAtZero' => true]]],
            ],
            'methods' => [
                'type' => 'doughnut',
                'data' => [
                    'labels' => array_column($methods, 'label'),
                    'datasets' => [['data' => array_column($methods, 'total'), 'backgroundColor' => ['#ea580c', '#0ea5e9', '#22c55e', '#a855f7', '#eab308']]],
                ],
                'options' => ['cutout' => '62%', 'plugins' => ['legend' => ['position' => 'bottom']]],
            ],
            'top' => [
                'type' => 'bar',
                'data' => [
                    'labels' => $top->pluck('name')->all(),
                    'datasets' => [['label' => 'Chiffre d\'affaires', 'data' => $top->pluck('revenue')->map(fn ($v) => (float) $v)->all(), 'backgroundColor' => '#fb923c', 'borderRadius' => 6]],
                ],
                'options' => ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]],
            ],
        ];

        return view('livewire.manager.dashboard', [
            'todaySummary' => $stats->summary($today, $today),
            'periodSummary' => $stats->summary($from, $today),
            'quarters' => $quarters,
            'charts' => $charts,
            'openOrders' => Order::where('status', OrderStatus::Open)->count(),
            'lowStock' => Product::active()->lowStock()->orderBy('stock_quantity')->limit(6)->get(),
            'years' => range((int) now()->year, (int) now()->year - 4),
        ]);
    }
}
