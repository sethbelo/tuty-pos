<?php

use App\Enums\Role;
use App\Livewire\Manager\Staff;
use App\Models\Establishment;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->est = Establishment::factory()->create();
    $this->admin = User::factory()->admin()->of($this->est)->create();
    $this->manager = User::factory()->manager()->of($this->est)->create();
    $this->cashier = User::factory()->cashier()->of($this->est)->create();
});

test('la hiérarchie des rôles donne la priorité à l\'administrateur', function () {
    expect($this->admin->hasRole(Role::Manager))->toBeTrue()
        ->and($this->admin->hasRole(Role::Cashier))->toBeTrue()
        ->and($this->manager->hasRole(Role::Admin))->toBeFalse()
        ->and($this->manager->hasRole(Role::Cashier))->toBeTrue()
        ->and($this->cashier->hasRole(Role::Manager))->toBeFalse();
});

test('un gérant ne peut créer que des comptes caisse', function () {
    Livewire::actingAs($this->manager)->test(Staff::class)
        ->call('create')
        ->set('name', 'Nouveau gérant')->set('email', 'g2@test.test')->set('password', 'password123')->set('role', 'manager')
        ->call('save')
        ->assertHasErrors('role');

    Livewire::actingAs($this->manager)->test(Staff::class)
        ->call('create')
        ->set('name', 'Nouvelle caissière')->set('email', 'c2@test.test')->set('password', 'password123')->set('role', 'cashier')
        ->call('save')
        ->assertHasNoErrors();

    expect(User::where('email', 'c2@test.test')->first()->establishment_id)->toBe($this->est->id);
});

test('un gérant ne peut pas modifier un administrateur', function () {
    Livewire::actingAs($this->manager)->test(Staff::class)->call('edit', $this->admin->id)->assertForbidden();
});

test('l\'administrateur peut créer un gérant et désactiver un compte', function () {
    Livewire::actingAs($this->admin)->test(Staff::class)
        ->call('create')
        ->set('name', 'Gérant 2')->set('email', 'g2@test.test')->set('password', 'password123')->set('role', 'manager')
        ->call('save')->assertHasNoErrors()
        ->call('toggleActive', $this->cashier->id);

    expect(User::where('email', 'g2@test.test')->first()->role)->toBe(Role::Manager)
        ->and($this->cashier->fresh()->is_active)->toBeFalse();

    // Un compte désactivé est déconnecté à la requête suivante.
    $this->actingAs($this->cashier->fresh())->get(route('pos'))->assertRedirect(route('login'));
});

test('l\'administrateur ne peut pas se désactiver lui-même', function () {
    Livewire::actingAs($this->admin)->test(Staff::class)->call('toggleActive', $this->admin->id);
    expect($this->admin->fresh()->is_active)->toBeTrue();
});
