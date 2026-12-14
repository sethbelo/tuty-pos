<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Pos\CashRegister;
use App\Livewire\Pos\Terminal;
use App\Models\DiningTable;
use App\Models\Establishment;
use App\Models\Order;
use App\Models\Product;
use App\Models\Room;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create(['tax_rate' => 16]);
    $this->cashier = User::factory()->cashier()->of($this->establishment)->create();
    $room = Room::factory()->create(['establishment_id' => $this->establishment->id]);
    $this->table = DiningTable::factory()->create(['room_id' => $room->id, 'establishment_id' => $this->establishment->id, 'name' => 'T1']);
    $this->burger = Product::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Burger', 'price' => 5000, 'stock_quantity' => 10]);
    $this->soda = Product::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Soda', 'price' => 1500, 'stock_quantity' => 20]);
});

test('une vente se fait de bout en bout : commande, paiement puis reçu', function () {
    $this->actingAs($this->cashier);

    // 1. Ouverture de la caisse
    Livewire::test(CashRegister::class)->set('openingFloat', '10000')->call('open')->assertHasNoErrors();
    expect($this->cashier->openCashSession())->not->toBeNull();

    // 2. Prise de commande sur une table
    $pos = Livewire::test(Terminal::class)
        ->call('selectTable', $this->table->id)
        ->call('addProduct', $this->burger->id)
        ->call('addProduct', $this->burger->id)
        ->call('addProduct', $this->soda->id);

    $order = Order::firstOrFail();
    expect($order->dining_table_id)->toBe($this->table->id)
        ->and((float) $order->total)->toBe(11500.0)
        ->and($order->status)->toBe(OrderStatus::Open)
        ->and($this->table->openOrder()->exists())->toBeTrue();

    // 3. Encaissement en espèces avec rendu de monnaie
    $pos->call('openPayment')
        ->set('payMethod', 'cash')
        ->set('payAmount', '20000')
        ->call('pay')
        ->assertHasNoErrors()
        ->assertSet('paidOrderId', $order->id)
        ->assertSet('orderId', null);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Closed)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and((float) $order->amount_paid)->toBe(11500.0)
        ->and((float) $order->payments->first()->change)->toBe(8500.0)
        ->and((float) $this->burger->fresh()->stock_quantity)->toBe(8.0)
        ->and((float) $this->soda->fresh()->stock_quantity)->toBe(19.0)
        ->and($this->table->openOrder()->exists())->toBeFalse();

    // 4. Reçu imprimable dans les trois formats
    foreach (['58', '80', 'a4'] as $format) {
        $this->get(route('print.receipt', ['order' => $order, 'format' => $format]))
            ->assertOk()
            ->assertSee($order->reference())
            ->assertSee('Burger')
            ->assertSee('PAYÉ')
            ->assertSee('fmt-'.$format);
    }

    // 5. Clôture de caisse
    Livewire::test(CashRegister::class)->set('countedCash', '21500')->call('close')->assertHasNoErrors();
    $session = $this->cashier->cashSessions()->first();
    expect((float) $session->expected_cash)->toBe(21500.0)
        ->and((float) $session->difference)->toBe(0.0);
    $this->get(route('print.cash-session', $session))->assertOk()->assertSee('Contrôle des espèces');
});

test('le paiement exige une session de caisse ouverte', function () {
    $this->actingAs($this->cashier);

    Livewire::test(Terminal::class)
        ->call('addProduct', $this->burger->id)
        ->call('openPayment');

    expect(Order::first()->payments()->count())->toBe(0);
});

test('les paiements partiels et multi-moyens mettent à jour le statut', function () {
    $this->actingAs($this->cashier);
    Livewire::test(CashRegister::class)->set('openingFloat', '0')->call('open');

    $pos = Livewire::test(Terminal::class)
        ->call('selectTable', $this->table->id)
        ->call('addProduct', $this->burger->id)
        ->call('addProduct', $this->burger->id);

    $pos->call('openPayment')->set('payMethod', 'mobile_money')->set('payAmount', '4000')->set('payReference', 'MM-123')->call('pay');
    $order = Order::first();
    expect($order->payment_status)->toBe(PaymentStatus::Partial)->and($order->isOpen())->toBeTrue();

    // Un paiement par carte ne peut pas dépasser le solde.
    $pos->call('openPayment')->set('payMethod', 'card')->set('payAmount', '9000')->call('pay')->assertHasErrors('amount');

    $pos->call('openPayment')->set('payMethod', 'card')->set('payAmount', '6000')->call('pay')->assertHasNoErrors();
    $order->refresh();
    expect($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->status)->toBe(OrderStatus::Closed)
        ->and($order->payments)->toHaveCount(2);
});

test('une commande peut être clôturée impayée puis réglée par le gérant', function () {
    $this->actingAs($this->cashier);

    Livewire::test(Terminal::class)
        ->call('selectTable', $this->table->id)
        ->call('addProduct', $this->soda->id)
        ->call('closeOnAccount');

    $order = Order::first();
    expect($order->status)->toBe(OrderStatus::Closed)->and($order->payment_status)->toBe(PaymentStatus::Unpaid);

    $manager = User::factory()->manager()->of($this->establishment)->create();
    $this->actingAs($manager)->get(route('manager.payments', ['tab' => 'outstanding']))->assertSee($order->reference());

    Livewire::actingAs($manager)->test(\App\Livewire\Manager\OrderShow::class, ['order' => $order])
        ->set('payMethod', 'transfer')->set('payAmount', '1500')->call('pay')->assertHasNoErrors();

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

test('annuler une commande clôturée remet les articles en stock', function () {
    $this->actingAs($this->cashier);
    Livewire::test(Terminal::class)->call('selectTable', $this->table->id)->call('addProduct', $this->burger->id)->call('closeOnAccount');
    expect((float) $this->burger->fresh()->stock_quantity)->toBe(9.0);

    $order = Order::first();
    $manager = User::factory()->manager()->of($this->establishment)->create();
    Livewire::actingAs($manager)->test(\App\Livewire\Manager\OrderShow::class, ['order' => $order])->set('cancelReason', 'Erreur')->call('cancel');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and((float) $this->burger->fresh()->stock_quantity)->toBe(10.0);
});

test('la remise et la taxe incluse sont calculées', function () {
    $this->actingAs($this->cashier);
    Livewire::test(Terminal::class)
        ->call('selectTable', $this->table->id)
        ->call('addProduct', $this->burger->id)
        ->call('addProduct', $this->burger->id)
        ->set('discount', '1000')
        ->call('applyDiscount');

    $order = Order::first();
    expect((float) $order->subtotal)->toBe(10000.0)
        ->and((float) $order->total)->toBe(9000.0)
        ->and((float) $order->tax_amount)->toBe(round(9000 * 16 / 116, 2));
});
