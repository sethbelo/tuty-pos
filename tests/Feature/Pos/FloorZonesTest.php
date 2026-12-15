<?php

use App\Enums\AssignmentKind;
use App\Enums\TableShape;
use App\Livewire\Manager\Floor;
use App\Livewire\Pos\Terminal;
use App\Models\DiningTable;
use App\Models\Establishment;
use App\Models\Order;
use App\Models\Product;
use App\Models\Room;
use App\Models\User;
use App\Models\ZoneAssignment;
use Livewire\Livewire;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create();
    $this->admin = User::factory()->admin()->of($this->establishment)->create();
    $this->manager = User::factory()->manager()->of($this->establishment)->create();
    $this->cashier = User::factory()->cashier()->of($this->establishment)->create(['name' => 'Grâce Serveuse']);
    $this->room = Room::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Terrasse']);

    $this->other = Establishment::factory()->create();
    $this->outsider = User::factory()->cashier()->of($this->other)->create();
    $this->otherRoom = Room::factory()->create(['establishment_id' => $this->other->id]);
});

/* ---------- Administration de la salle ---------- */

test('seuls les rôles ayant le droit « salle » accèdent à la personnalisation', function () {
    $this->actingAs($this->admin)->get(route('manager.floor'))->assertOk()->assertSee('Zones & tables');
    $this->actingAs($this->manager)->get(route('manager.floor'))->assertOk();

    $this->manager->update(['permissions' => ['stock.manage']]);
    $this->actingAs($this->manager->fresh())->get(route('manager.floor'))->assertForbidden();
});

test('une zone se crée avec sa couleur, sa description et son ordre', function () {
    $this->actingAs($this->admin);

    Livewire::test(Floor::class)
        ->call('createRoom')
        ->set('roomName', 'Salon VIP')
        ->set('roomDescription', 'Sur réservation')
        ->set('roomColor', 'violet')
        ->call('saveRoom')
        ->assertHasNoErrors();

    $vip = Room::where('name', 'Salon VIP')->firstOrFail();
    expect($vip->color)->toBe('violet')
        ->and($vip->description)->toBe('Sur réservation')
        ->and($vip->establishment_id)->toBe($this->establishment->id)
        ->and($vip->position)->toBeGreaterThan($this->room->position);

    Livewire::test(Floor::class)->set('roomName', 'X')->set('roomColor', 'fluo')->call('saveRoom')->assertHasErrors('roomColor');

    // Monter la zone la place devant la Terrasse.
    Livewire::test(Floor::class)->call('moveRoom', $vip->id, -1);
    expect(Room::orderBy('position')->pluck('name')->all())->toBe(['Salon VIP', 'Terrasse']);
});

test('on génère plusieurs tables d’un coup avec le nombre de places voulu', function () {
    $this->actingAs($this->admin);
    DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $this->room->id, 'name' => 'E1']);

    Livewire::test(Floor::class)
        ->call('openBulk', $this->room->id)
        ->assertSet('bulkStart', 2)
        ->set('bulkCount', 3)
        ->set('bulkSeats', 6)
        ->set('bulkPrefix', 'E')
        ->set('bulkShape', 'round')
        ->call('generateTables')
        ->assertHasNoErrors();

    $tables = $this->room->tables()->get();
    expect($tables->pluck('name')->all())->toBe(['E1', 'E2', 'E3', 'E4'])
        ->and($tables->where('seats', 6))->toHaveCount(3)
        ->and($tables->last()->shape)->toBe(TableShape::Round);

    Livewire::test(Floor::class)->set('bulkRoomId', $this->room->id)->set('bulkCount', 80)->call('generateTables')->assertHasErrors('bulkCount');
    Livewire::test(Floor::class)->set('bulkRoomId', $this->otherRoom->id)->call('generateTables')->assertHasErrors('bulkRoomId');
});

test('le nombre de places et la forme de chaque table se personnalisent', function () {
    $this->actingAs($this->admin);
    $table = DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $this->room->id, 'seats' => 4]);

    Livewire::test(Floor::class)
        ->call('editTable', $table->id)
        ->set('seats', 10)
        ->set('shape', 'rect')
        ->call('saveTable')
        ->assertHasNoErrors();

    expect($table->fresh())->seats->toBe(10)->shape->toBe(TableShape::Rectangle);
});

test('on affecte un serveur du personnel ou un prestataire sans compte à une zone', function () {
    $this->actingAs($this->admin);

    Livewire::test(Floor::class)
        ->call('createAssignment', $this->room->id)
        ->set('assignKind', 'waiter')
        ->set('assignSource', 'staff')
        ->set('assignUserId', (string) $this->cashier->id)
        ->set('assignShift', 'Soir')
        ->call('saveAssignment')
        ->assertHasNoErrors();

    Livewire::test(Floor::class)
        ->call('createAssignment', $this->room->id)
        ->set('assignKind', 'contractor')
        ->set('assignSource', 'external')
        ->set('assignName', 'Dieudonné Kasongo')
        ->set('assignCompany', 'Élite Service')
        ->call('saveAssignment')
        ->assertHasNoErrors();

    $assignments = $this->room->assignments()->get();
    expect($assignments)->toHaveCount(2)
        ->and($assignments->firstWhere('user_id', $this->cashier->id)->kind)->toBe(AssignmentKind::Waiter)
        ->and($assignments->firstWhere('name', 'Dieudonné Kasongo')->displayName())->toBe('Dieudonné Kasongo')
        ->and($assignments->firstWhere('name', 'Dieudonné Kasongo')->company)->toBe('Élite Service');

    // Doublon, membre d'un autre établissement, nom manquant : refusés.
    Livewire::test(Floor::class)->call('createAssignment', $this->room->id)->set('assignUserId', (string) $this->cashier->id)->call('saveAssignment')->assertHasErrors('assignUserId');
    Livewire::test(Floor::class)->call('createAssignment', $this->room->id)->set('assignUserId', (string) $this->outsider->id)->call('saveAssignment')->assertHasErrors('assignUserId');
    Livewire::test(Floor::class)->call('createAssignment', $this->room->id)->set('assignSource', 'external')->call('saveAssignment')->assertHasErrors('assignName');
    expect(ZoneAssignment::count())->toBe(2);

    $this->get(route('manager.floor'))->assertSee('Grâce Serveuse')->assertSee('Dieudonné Kasongo');
});

test('une zone d’un autre établissement reste invisible et inaccessible', function () {
    $this->actingAs($this->admin);

    Livewire::test(Floor::class)->assertDontSee($this->otherRoom->name);
    Livewire::test(Floor::class)->call('editRoom', $this->otherRoom->id)->assertNotFound();
    Livewire::test(Floor::class)->call('deleteRoom', $this->otherRoom->id)->assertNotFound();
    expect($this->otherRoom->fresh())->not->toBeNull();
});

/* ---------- Caisse plein écran ---------- */

test('la caisse s’ouvre en plein écran, sans menu latéral, avec ses informations', function () {
    Product::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Poulet mayo']);

    $this->actingAs($this->cashier)->get(route('pos'))
        ->assertOk()
        ->assertDontSee('<ui-sidebar', false)
        ->assertDontSee('Ctrl + K pour rechercher')
        ->assertSee('Basculer le plein écran')
        ->assertSee('Catégories')
        ->assertSee('Poulet mayo')
        ->assertSee('Panier')
        ->assertSee('En cours')
        ->assertSee('Tables');
});

test('le panneau des tables montre les places libres, les zones et leur personnel', function () {
    $this->actingAs($this->cashier);
    $t1 = DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $this->room->id, 'name' => 'E1', 'seats' => 4]);
    DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $this->room->id, 'name' => 'E2', 'seats' => 6]);
    ZoneAssignment::create(['establishment_id' => $this->establishment->id, 'room_id' => $this->room->id, 'user_id' => $this->cashier->id, 'kind' => 'waiter']);
    $closed = Room::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Cave fermée', 'is_active' => false]);
    DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $closed->id]);

    $pos = Livewire::test(Terminal::class)->call('showPanel', 'tables')
        ->assertSee('Terrasse')
        ->assertSee('Grâce Serveuse')
        ->assertDontSee('Cave fermée');
    expect($pos->instance()->availability)->toBe(['tables' => 2, 'freeTables' => 2, 'seats' => 10, 'freeSeats' => 10]);

    $pos->call('selectTable', $t1->id)->assertSet('panel', 'cart');
    unset($pos->instance()->rooms, $pos->instance()->availability);
    expect($pos->instance()->availability)->toMatchArray(['freeTables' => 1, 'freeSeats' => 6])
        ->and($pos->instance()->zoneStaff->first()->user_id)->toBe($this->cashier->id);
});

test('les commandes en cours se listent et se reprennent depuis le panneau', function () {
    $this->actingAs($this->cashier);
    $table = DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $this->room->id, 'name' => 'E7']);
    $dineIn = Order::create(['establishment_id' => $this->establishment->id, 'user_id' => $this->cashier->id, 'number' => 41, 'dining_table_id' => $table->id, 'type' => 'dine_in', 'status' => 'open']);
    Order::create(['establishment_id' => $this->establishment->id, 'user_id' => $this->cashier->id, 'number' => 42, 'type' => 'takeaway', 'status' => 'open']);
    Order::create(['establishment_id' => $this->establishment->id, 'user_id' => $this->cashier->id, 'number' => 43, 'type' => 'takeaway', 'status' => 'closed', 'closed_at' => now()]);

    Livewire::test(Terminal::class)
        ->call('showPanel', 'orders')
        ->assertSee('Terrasse · E7')
        ->assertSee('À emporter')
        ->assertDontSee('CMD-0043')
        ->call('loadOrder', $dineIn->id)
        ->assertSet('orderId', $dineIn->id)
        ->assertSet('panel', 'cart')
        ->assertSee('Addition')
        ->assertSee('Paiement');
});

test('le nombre de couverts se règle sur la commande de la table', function () {
    $this->actingAs($this->cashier);
    $table = DiningTable::factory()->create(['establishment_id' => $this->establishment->id, 'room_id' => $this->room->id, 'seats' => 4]);

    $pos = Livewire::test(Terminal::class)->call('selectTable', $table->id)->call('setGuests', 3);
    expect(Order::firstOrFail()->guests)->toBe(3);

    $pos->call('setGuests', 500);
    expect(Order::firstOrFail()->guests)->toBe(99);
});
