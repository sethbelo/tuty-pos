<?php

use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    $this->manager = User::where('email', 'gerant@tuty.test')->first();
    $this->cashier = User::where('email', 'caisse@tuty.test')->first();
});

test('chaque rapport imprimable s\'affiche dans les trois formats', function () {
    $this->actingAs($this->manager);
    $order = Order::where('status', 'closed')->latest('id')->first();
    $payment = Payment::latest('id')->first();
    $session = CashSession::first();

    $urls = [
        route('print.receipt', $order),
        route('print.order', $order),
        route('print.payment', $payment),
        route('print.cash-session', $session),
        route('print.sales'),
        route('print.payments'),
        route('print.inventory'),
        route('print.inventory', ['sheet' => 1]),
        route('print.movements'),
        route('print.stats', ['from' => now()->subDays(30)->toDateString(), 'to' => now()->toDateString()]),
    ];

    foreach ($urls as $url) {
        foreach (['58', '80', 'a4'] as $format) {
            $this->get($url.(str_contains($url, '?') ? '&' : '?').'format='.$format)
                ->assertOk()
                ->assertSee('Restaurant Le Baobab')
                ->assertSee('Merci de votre visite', false);
        }
    }
});

test('les rapports de gestion sont réservés aux gérants', function () {
    $this->actingAs($this->cashier);
    $this->get(route('print.sales'))->assertForbidden();
    $this->get(route('print.inventory'))->assertForbidden();
    $this->get(route('print.stats'))->assertForbidden();

    // Une caissière ne peut imprimer que ses propres clôtures.
    $other = CashSession::where('user_id', '!=', $this->cashier->id)->first();
    $this->get(route('print.cash-session', $other))->assertForbidden();
});

test('les statistiques journalières et trimestrielles sont cohérentes', function () {
    $this->actingAs($this->manager);
    $stats = app(StatsService::class);
    $today = CarbonImmutable::today();

    $daily = $stats->daily($today->subDays(29), $today);
    expect($daily)->toHaveCount(30);

    $summary = $stats->summary($today->subDays(29), $today);
    expect($summary['revenue'])->toEqualWithDelta(array_sum(array_column($daily, 'revenue')), 0.01)
        ->and($summary['orders'])->toBe(array_sum(array_column($daily, 'orders')));

    $quarters = $stats->quarterly($today->year);
    $yearRevenue = (float) Order::where('status', 'closed')->whereYear('closed_at', $today->year)->sum('total');
    expect(array_sum(array_column($quarters, 'revenue')))->toEqualWithDelta($yearRevenue, 0.01);

    $this->get(route('manager.dashboard'))->assertOk()->assertSee('Ventes journalières')->assertSee('Ventes trimestrielles');
});
