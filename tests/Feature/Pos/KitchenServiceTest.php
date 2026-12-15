<?php

use App\Enums\KitchenStatus;
use App\Livewire\Manager\Staff;
use App\Livewire\Pos\Terminal;
use App\Livewire\Service\Kitchen;
use App\Livewire\Service\PinLogin;
use App\Livewire\Service\Waiter;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Establishment;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\Product;
use App\Models\Room;
use App\Models\User;
use App\Support\ScanCode;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create(['slug' => 'le-test']);
    $this->admin = User::factory()->admin()->of($this->establishment)->create();
    $this->cashier = User::factory()->cashier()->of($this->establishment)->create();
    $this->waiter = User::factory()->waiter()->of($this->establishment)->create(['name' => 'Sarah Serveuse']);
    $this->cook = User::factory()->kitchen()->of($this->establishment)->create(['name' => 'Chef Cuisine']);

    $kitchenCat = Category::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Plats', 'sends_to_kitchen' => true]);
    $barCat = Category::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Boissons', 'sends_to_kitchen' => false]);
    $this->dish = Product::factory()->create(['establishment_id' => $this->establishment->id, 'category_id' => $kitchenCat->id, 'name' => 'Poulet mayo', 'price' => 15000]);
    $this->soda = Product::factory()->create(['establishment_id' => $this->establishment->id, 'category_id' => $barCat->id, 'name' => 'Soda', 'price' => 2500, 'barcode' => '5449000000996', 'sku' => 'SODA-1']);

    $room = Room::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Terrasse']);
    $this->table = DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $room->id, 'name' => 'T3']);

    $this->other = Establishment::factory()->create(['slug' => 'ailleurs']);
});

/* ---------- Code-barres et QR code ---------- */

test('un code scanné est reconnu brut, dans une adresse ou dans un QR code JSON', function () {
    expect(ScanCode::normalize(' 5449000000996 '))->toBe('5449000000996')
        ->and(ScanCode::normalize('https://tuty.app/p/SODA-1'))->toBe('SODA-1')
        ->and(ScanCode::normalize('https://tuty.app/article?code=5449000000996'))->toBe('5449000000996')
        ->and(ScanCode::normalize('{"code":"SODA-1"}'))->toBe('SODA-1');
});

test('scanner un code-barres ajoute l’article au panier de la caisse', function () {
    $this->actingAs($this->cashier);
    Product::factory()->create(['establishment_id' => $this->other->id, 'barcode' => '999']);

    $pos = Livewire::test(Terminal::class)->call('scan', '5449000000996')->call('scan', '{"code":"SODA-1"}');
    $order = Order::firstOrFail();
    expect((float) $order->items()->first()->quantity)->toBe(2.0)
        ->and($order->items()->first()->product_id)->toBe($this->soda->id);

    $pos->call('scan', '999');
    expect($order->items()->count())->toBe(1);
});

/* ---------- Connexion par code PIN ---------- */

test('un serveur se connecte avec son code à 6 chiffres et arrive sur son écran', function () {
    $pin = $this->waiter->regeneratePin();
    expect($pin)->toMatch('/^\d{6}$/')->and($this->waiter->fresh()->pin_hash)->not->toContain($pin);

    Livewire::test(PinLogin::class, ['establishment' => $this->establishment])
        ->set('pin', $pin)
        ->assertRedirect(route('service.waiter'));

    $this->assertAuthenticatedAs($this->waiter);
    $this->get(route('service.waiter'))->assertOk()->assertSee('Service en salle');
    $this->get(route('pos'))->assertForbidden();
});

test('la cuisine arrive sur l’écran cuisine ; un mauvais code ou un autre établissement échoue', function () {
    $pin = $this->cook->regeneratePin();

    Livewire::test(PinLogin::class, ['establishment' => $this->other])->set('pin', $pin)->assertHasErrors('pin');
    $this->assertGuest();

    Livewire::test(PinLogin::class, ['establishment' => $this->establishment])->set('pin', $pin)->assertRedirect(route('service.kitchen'));
    $this->assertAuthenticatedAs($this->cook);
    $this->get(route('service.waiter'))->assertForbidden();
});

test('les essais de code sont limités', function () {
    RateLimiter::clear('pin-login:'.$this->establishment->id.':127.0.0.1');
    $component = Livewire::test(PinLogin::class, ['establishment' => $this->establishment]);
    foreach (range(1, PinLogin::MAX_ATTEMPTS) as $i) {
        $component->set('pin', '000001')->assertHasErrors('pin');
    }
    $pin = $this->waiter->regeneratePin();
    $component->set('pin', $pin)->assertHasErrors('pin');
    $this->assertGuest();
});

test('le personnel crée un compte serveur sans e-mail et reçoit son code PIN', function () {
    $this->actingAs($this->admin);

    Livewire::test(Staff::class)
        ->call('create')
        ->set('name', 'Nouvelle Serveuse')
        ->set('role', 'waiter')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('revealedFor', 'Nouvelle Serveuse');

    $user = User::where('name', 'Nouvelle Serveuse')->firstOrFail();
    expect($user->email)->toBeNull()->and($user->hasPin())->toBeTrue();

    // Un administrateur ne peut pas recevoir de PIN.
    Livewire::test(Staff::class)->call('generatePin', $this->admin->id);
    expect($this->admin->fresh()->hasPin())->toBeFalse();
});

/* ---------- Écran serveur ---------- */

test('la serveuse envoie la commande de la table : les plats partent en cuisine, à valider', function () {
    $this->actingAs($this->waiter);

    Livewire::test(Waiter::class)
        ->call('selectTable', $this->table->id)
        ->assertSet('view', 'menu')
        ->call('add', $this->dish->id)
        ->call('add', $this->dish->id)
        ->call('add', $this->soda->id)
        ->set('cart.p'.$this->dish->id.'.note', 'Sans piment')
        ->set('kitchenNote', 'Allergie arachide')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('cart', []);

    $order = Order::firstOrFail();
    expect($order->dining_table_id)->toBe($this->table->id)
        ->and($order->waiter_id)->toBe($this->waiter->id)
        ->and((float) $order->total)->toBe(32500.0);

    $ticket = KitchenTicket::with('items')->firstOrFail();
    expect($ticket->status)->toBe(KitchenStatus::Pending)
        ->and($ticket->waiter_id)->toBe($this->waiter->id)
        ->and($ticket->note)->toBe('Allergie arachide')
        ->and($ticket->items)->toHaveCount(1)
        ->and($ticket->items->first()->name)->toBe('Poulet mayo')
        ->and((float) $ticket->items->first()->quantity)->toBe(2.0)
        ->and($ticket->items->first()->notes)->toBe('Sans piment');
});

test('un second envoi n’envoie que les nouveaux plats', function () {
    $this->actingAs($this->waiter);
    $screen = Livewire::test(Waiter::class)->call('selectTable', $this->table->id)->call('add', $this->dish->id)->call('send');
    $screen->call('add', $this->soda->id)->call('send');
    expect(KitchenTicket::count())->toBe(1);

    $screen->call('add', $this->dish->id)->call('send');
    expect(KitchenTicket::count())->toBe(2)
        ->and((float) KitchenTicket::latest('id')->first()->items()->sum('quantity'))->toBe(1.0);
});

test('un envoi sans table est refusé et un panier vide aussi', function () {
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->call('send')->assertHasErrors('cart');
    Livewire::test(Waiter::class)->call('add', $this->dish->id)->call('send');
    expect(Order::count())->toBe(0);
});

/* ---------- Écran cuisine ---------- */

test('la cuisine valide, prépare puis annonce le bon prêt ; le serveur le marque servi', function () {
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->call('selectTable', $this->table->id)->call('add', $this->dish->id)->call('send');
    $ticket = KitchenTicket::firstOrFail();

    $this->actingAs($this->cook);
    $kitchen = Livewire::test(Kitchen::class)->assertSee('Table T3 · Terrasse')->assertSee('Sarah Serveuse')->assertSet('pendingIds', [$ticket->id]);
    $kitchen->call('accept', $ticket->id);
    expect($ticket->fresh())->status->toBe(KitchenStatus::Preparing)->accepted_at->not->toBeNull()->handled_by->toBe($this->cook->id);

    $kitchen->call('ready', $ticket->id);
    expect($ticket->fresh()->status)->toBe(KitchenStatus::Ready);

    // Le serveur est prévenu (identifiant transmis à son écran pour l'alerte).
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->assertSet('readyIds', [$ticket->id])->assertSee('1 prête(s)')->call('show', 'suivi')->assertSee('Prête')
        ->call('markServed', $ticket->id);
    expect($ticket->fresh())->status->toBe(KitchenStatus::Served)->served_at->not->toBeNull();

    // Une étape ne se rejoue pas.
    $this->actingAs($this->cook);
    Livewire::test(Kitchen::class)->call('accept', $ticket->id);
    expect($ticket->fresh()->status)->toBe(KitchenStatus::Served);
});

test('un bon refusé garde son motif et ses plats redeviennent à envoyer', function () {
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->call('selectTable', $this->table->id)->call('add', $this->dish->id)->call('send');
    $ticket = KitchenTicket::firstOrFail();

    $this->actingAs($this->cook);
    Livewire::test(Kitchen::class)->call('startReject', $ticket->id)->call('reject')->assertHasErrors('rejectReason')
        ->set('rejectReason', 'Plus de poulet')->call('reject')->assertHasNoErrors();

    expect($ticket->fresh())->status->toBe(KitchenStatus::Rejected)->reject_reason->toBe('Plus de poulet')
        ->and(Order::first()->items()->first()->unsentQuantity())->toBe(1.0);
});

test('l’historique cuisine montre le nom du serveur et se filtre par serveur', function () {
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->call('selectTable', $this->table->id)->call('add', $this->dish->id)->call('send');

    $this->actingAs($this->cook);
    Livewire::test(Kitchen::class)->call('show', 'history')
        ->assertSee('Sarah Serveuse')->assertSee('1× Poulet mayo')
        ->set('waiterId', (string) $this->cashier->id)
        ->assertDontSee('1× Poulet mayo');
});

test('la caisse voit les bons envoyés en cuisine et envoie les plats d’une vente', function () {
    $this->actingAs($this->cashier);
    $pos = Livewire::test(Terminal::class)->call('selectTable', $this->table->id)->call('addProduct', $this->dish->id)
        ->assertSee('1 à envoyer')
        ->call('sendToKitchen');

    expect(KitchenTicket::firstOrFail()->waiter_id)->toBe($this->cashier->id);
    $pos->call('showPanel', 'kitchen')->assertSee('Table T3 · Terrasse')->assertSee('À valider');
});

test('les écrans de service sont réservés aux bons rôles et isolés par établissement', function () {
    $this->actingAs($this->cashier)->get(route('service.waiter'))->assertOk();
    $this->actingAs($this->cashier)->get(route('service.kitchen'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('service.kitchen'))->assertOk();

    $otherCook = User::factory()->kitchen()->of($this->other)->create();
    $this->actingAs($this->waiter);
    Livewire::test(Waiter::class)->call('selectTable', $this->table->id)->call('add', $this->dish->id)->call('send');

    $this->actingAs($otherCook);
    Livewire::test(Kitchen::class)->assertDontSee('Table T3')->assertSet('pendingIds', []);
});
