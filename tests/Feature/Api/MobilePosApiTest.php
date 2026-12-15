<?php

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Establishment;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\Product;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Bus::fake();
    $this->establishment = Establishment::factory()->create(['slug' => 'le-test', 'currency' => 'FC', 'currency_decimals' => 0]);
    $this->cashier = User::factory()->cashier()->of($this->establishment)->create(['email' => 'caisse@test.cd', 'password' => 'secret-123']);
    $this->waiter = User::factory()->waiter()->of($this->establishment)->create();

    $kitchen = Category::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Plats', 'sends_to_kitchen' => true]);
    $bar = Category::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Boissons', 'sends_to_kitchen' => false]);
    $this->dish = Product::factory()->create(['establishment_id' => $this->establishment->id, 'category_id' => $kitchen->id, 'name' => 'Poulet mayo', 'price' => 15000]);
    $this->soda = Product::factory()->create(['establishment_id' => $this->establishment->id, 'category_id' => $bar->id, 'name' => 'Soda', 'price' => 2500, 'barcode' => '5449000000996']);

    $room = Room::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Terrasse']);
    $this->table = DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $room->id, 'name' => 'T3']);

    $this->other = Establishment::factory()->create(['slug' => 'ailleurs']);
});

test('la caisse mobile se connecte par e-mail et reçoit un jeton avec ses réglages', function () {
    $response = $this->postJson('/api/v1/auth/login', ['email' => 'caisse@test.cd', 'password' => 'secret-123', 'device_name' => 'Tablette 1'])
        ->assertOk()
        ->assertJsonPath('data.user.id', $this->cashier->id)
        ->assertJsonPath('data.establishment.currency', 'FC')
        ->assertJsonPath('data.cash_session', null);

    $token = $response->json('data.token');
    expect($token)->toBeString();

    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.user.email', 'caisse@test.cd');
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    expect($this->cashier->tokens()->count())->toBe(0);
});

test('un mauvais mot de passe, un serveur ou un compte désactivé sont refusés', function () {
    $this->postJson('/api/v1/auth/login', ['email' => 'caisse@test.cd', 'password' => 'faux', 'device_name' => 'x'])->assertJsonValidationErrors('email');

    $this->waiter->update(['email' => 'serveur@test.cd', 'password' => 'secret-123']);
    $this->postJson('/api/v1/auth/login', ['email' => 'serveur@test.cd', 'password' => 'secret-123', 'device_name' => 'x'])->assertJsonValidationErrors('email');

    $token = $this->cashier->createToken('t')->plainTextToken;
    $this->cashier->update(['is_active' => false]);
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

test('un caissier se connecte avec son code PIN de l’établissement', function () {
    $pin = $this->cashier->regeneratePin();

    $this->postJson('/api/v1/auth/pin', ['establishment' => 'ailleurs', 'pin' => $pin, 'device_name' => 'x'])->assertJsonValidationErrors('pin');
    $this->postJson('/api/v1/auth/pin', ['establishment' => 'le-test', 'pin' => $pin, 'device_name' => 'x'])
        ->assertOk()->assertJsonPath('data.user.id', $this->cashier->id);
});

test('le catalogue, le scan et la salle ne montrent que l’établissement', function () {
    Product::factory()->create(['establishment_id' => $this->other->id, 'name' => 'Ailleurs', 'barcode' => '111']);
    Sanctum::actingAs($this->cashier);

    $this->getJson('/api/v1/catalog')->assertOk()
        ->assertJsonCount(2, 'data.products')
        ->assertJsonPath('data.products.0.name', 'Poulet mayo')
        ->assertJsonPath('data.products.0.sends_to_kitchen', true);

    $this->getJson('/api/v1/catalog/scan?code=5449000000996')->assertOk()->assertJsonPath('data.name', 'Soda');
    $this->getJson('/api/v1/catalog/scan?code=111')->assertNotFound();

    $this->getJson('/api/v1/floor')->assertOk()->assertJsonPath('data.0.tables.0.name', 'T3')->assertJsonPath('data.0.tables.0.open_order', null);
});

test('une vente complète : table, articles, cuisine, paiement en espèces avec monnaie', function () {
    Sanctum::actingAs($this->cashier);

    $this->postJson('/api/v1/orders/1/payments', ['method' => 'cash', 'amount' => 1])->assertNotFound();

    $id = $this->postJson('/api/v1/orders', ['table_id' => $this->table->id])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/orders', ['table_id' => $this->table->id])->assertOk()->assertJsonPath('data.id', $id);

    $this->postJson("/api/v1/orders/$id/items", ['product_id' => $this->dish->id, 'quantity' => 2])->assertOk();
    $item = $this->postJson("/api/v1/orders/$id/items", ['product_id' => $this->soda->id])
        ->assertOk()
        ->assertJsonPath('data.total', 32500)
        ->assertJsonPath('data.unsent_kitchen', 2)
        ->json('data.items.1.id');

    $this->patchJson("/api/v1/orders/$id/items/$item", ['quantity' => 3])->assertOk()->assertJsonPath('data.total', 37500);
    $this->postJson("/api/v1/orders/$id/kitchen")->assertOk()->assertJsonPath('data.unsent_kitchen', 0)->assertJsonPath('data.kitchen_tickets.0.status', 'pending');

    $this->postJson("/api/v1/orders/$id/payments", ['method' => 'cash', 'amount' => 40000])->assertJsonValidationErrors('amount');
    $this->postJson('/api/v1/cash-session', ['opening_float' => 10000])->assertCreated()->assertJsonPath('data.is_open', true);

    $this->postJson("/api/v1/orders/$id/payments", ['method' => 'cash', 'amount' => 40000])
        ->assertCreated()
        ->assertJsonPath('data.status', 'closed')
        ->assertJsonPath('meta.payment.change', 2500);

    expect(Order::find($id)->status)->toBe(OrderStatus::Closed)
        ->and((float) $this->soda->fresh()->stock_quantity)->toBe((float) $this->soda->stock_quantity - 3);

    $this->getJson('/api/v1/cash-session')->assertJsonPath('data.expected_cash', 47500);
    $this->getJson('/api/v1/orders?scope=today')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/orders?scope=open')->assertJsonCount(0, 'data');

    $this->postJson('/api/v1/cash-session/close', ['counted_cash' => 47000])->assertOk()->assertJsonPath('data.difference', -500);
});

test('l’encaissement envoie d’abord les plats en cuisine ; remise et annulation suivent les permissions', function () {
    Sanctum::actingAs($this->cashier);
    $this->postJson('/api/v1/cash-session', ['opening_float' => 0]);

    $id = $this->postJson('/api/v1/orders')->assertCreated()->assertJsonPath('data.type', 'takeaway')->json('data.id');
    $this->postJson("/api/v1/orders/$id/items", ['product_id' => $this->dish->id]);
    $this->postJson("/api/v1/orders/$id/payments", ['method' => 'card', 'amount' => 5000])
        ->assertCreated()->assertJsonPath('data.payment_status', 'partial');
    expect(KitchenTicket::count())->toBe(1);

    $this->postJson("/api/v1/orders/$id/payments", ['method' => 'card', 'amount' => 20000])->assertJsonValidationErrors('amount');

    $this->establishment->update(['role_permissions' => ['cashier' => []]]);
    Sanctum::actingAs($this->cashier->fresh());
    $this->postJson("/api/v1/orders/$id/discount", ['discount' => 1000])->assertForbidden();
    $this->postJson("/api/v1/orders/$id/cancel")->assertForbidden();
});

test('une commande d’un autre établissement est introuvable', function () {
    $foreign = Order::withoutGlobalScopes()->create([
        'establishment_id' => $this->other->id, 'number' => 1, 'user_id' => User::factory()->cashier()->of($this->other)->create()->id,
        'type' => 'takeaway', 'status' => 'open', 'payment_status' => 'unpaid',
    ]);
    Sanctum::actingAs($this->cashier);

    $this->getJson("/api/v1/orders/{$foreign->id}")->assertNotFound();
    $this->postJson("/api/v1/orders/{$foreign->id}/items", ['product_id' => $this->dish->id])->assertNotFound();
});
