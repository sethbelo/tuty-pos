<?php

use App\Livewire\Manager\Inventory;
use App\Livewire\Manager\Staff;
use App\Models\Establishment;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Livewire\Livewire;

beforeEach(function () {
    $this->a = Establishment::factory()->create(['name' => 'Établissement A']);
    $this->b = Establishment::factory()->create(['name' => 'Établissement B']);
    $this->adminA = User::factory()->admin()->of($this->a)->create();
    $this->adminB = User::factory()->admin()->of($this->b)->create();
    $this->productA = Product::factory()->create(['establishment_id' => $this->a->id, 'name' => 'Produit secret A']);

    $this->actingAs($this->adminA);
    $service = app(OrderService::class);
    $this->orderA = $service->open($this->adminA);
    $service->addProduct($this->orderA, $this->productA);
});

test('les requêtes sont limitées à l\'établissement de l\'utilisateur', function () {
    $this->actingAs($this->adminB);

    expect(Product::count())->toBe(0)
        ->and(Order::count())->toBe(0)
        ->and(Product::find($this->productA->id))->toBeNull();
});

test('un utilisateur ne peut pas consulter les documents d\'un autre établissement', function () {
    $this->actingAs($this->adminB);

    $this->get(route('print.receipt', $this->orderA))->assertNotFound();
    $this->get(route('print.order', $this->orderA))->assertNotFound();
    $this->get(route('manager.orders.show', $this->orderA))->assertNotFound();
    $this->get(route('manager.inventory'))->assertOk()->assertDontSee('Produit secret A');
});

test('les numéros de commande sont propres à chaque établissement', function () {
    $this->actingAs($this->adminB);
    $orderB = app(OrderService::class)->open($this->adminB);

    expect($orderB->number)->toBe(1)->and($this->orderA->number)->toBe(1)
        ->and($orderB->establishment_id)->toBe($this->b->id);
});

test('les créations sont rattachées automatiquement à l\'établissement courant', function () {
    $this->actingAs($this->adminB);

    Livewire::test(Inventory::class)
        ->set('name', 'Mojito')->set('price', '9000')->set('unit', 'verre')
        ->call('save')->assertHasNoErrors();

    expect(Product::withoutGlobalScopes()->where('name', 'Mojito')->first()->establishment_id)->toBe($this->b->id);
});

test('un administrateur ne peut pas modifier le personnel d\'un autre établissement', function () {
    $this->actingAs($this->adminB);

    Livewire::test(Staff::class)->call('edit', $this->adminA->id)->assertNotFound();
});
