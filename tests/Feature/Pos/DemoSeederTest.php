<?php

use App\Enums\Role;
use App\Models\Establishment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Livewire\Volt\Volt;

beforeEach(fn () => $this->seed(DemoSeeder::class));

test('le seeder crée un établissement de démo avec un compte par rôle', function () {
    $demo = Establishment::where('slug', 'le-baobab')->firstOrFail();

    foreach ([Role::Admin, Role::Manager, Role::Cashier] as $role) {
        expect(User::where('establishment_id', $demo->id)->where('role', $role)->exists())->toBeTrue();
    }
});

test('chaque rôle peut se connecter et arrive dans son espace', function (string $email, string $home) {
    Volt::test('pages.auth.login')
        ->set('form.email', $email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasNoErrors();

    $this->assertAuthenticated();
    $this->get(route('dashboard'))->assertRedirect(route($home));
    $this->get(route($home))->assertOk();
})->with([
    'administrateur' => ['admin@tuty.test', 'manager.dashboard'],
    'gérant' => ['gerant@tuty.test', 'manager.dashboard'],
    'caissière' => ['caisse@tuty.test', 'pos'],
]);

test('les pages de chaque espace répondent pour le bon rôle', function () {
    $admin = User::where('email', 'admin@tuty.test')->first();
    $manager = User::where('email', 'gerant@tuty.test')->first();
    $cashier = User::where('email', 'caisse@tuty.test')->first();

    $posPages = ['pos', 'pos.orders', 'pos.session'];
    $managerPages = ['manager.dashboard', 'manager.sales', 'manager.payments', 'manager.inventory', 'manager.movements',
        'manager.categories', 'manager.floor', 'manager.staff', 'manager.cash-sessions', 'manager.reports'];

    foreach ($posPages as $page) {
        $this->actingAs($cashier)->get(route($page))->assertOk();
    }
    foreach ($managerPages as $page) {
        $this->actingAs($cashier)->get(route($page))->assertForbidden();
        $this->actingAs($manager)->get(route($page))->assertOk();
        $this->actingAs($admin)->get(route($page))->assertOk();
    }

    $this->actingAs($cashier)->get(route('admin.establishment'))->assertForbidden();
    $this->actingAs($manager)->get(route('admin.establishment'))->assertForbidden();
    // L'ancienne page d'administration renvoie vers l'onglet « Établissement » des paramètres.
    $this->actingAs($admin)->get(route('admin.establishment'))->assertRedirect('/parametres?onglet=etablissement');
    $this->actingAs($admin)->get(route('settings', ['onglet' => 'etablissement']))->assertOk()->assertSee('Informations légales');

    // L'administrateur a aussi accès à la caisse (priorité sur les autres rôles).
    $this->actingAs($admin)->get(route('pos'))->assertOk();
});
