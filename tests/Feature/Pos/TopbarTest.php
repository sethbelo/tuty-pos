<?php

use App\Livewire\Layout\GlobalSearch;
use App\Livewire\Layout\ThemeSwitcher;
use App\Models\Establishment;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create();
    $this->admin = User::factory()->admin()->of($this->establishment)->create(['name' => 'Aline Admin']);
    $this->manager = User::factory()->manager()->of($this->establishment)->create(['name' => 'Patrick Gérant']);
    $this->cashier = User::factory()->cashier()->of($this->establishment)->create(['name' => 'Grâce Caisse']);
    Product::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Brochettes de bœuf', 'sku' => 'BROC-9']);

    $this->other = Establishment::factory()->create();
    Product::factory()->create(['establishment_id' => $this->other->id, 'name' => 'Brochettes voisines']);
});

function makeOrder(User $user, int $number, string $status = 'closed'): Order
{
    return Order::create([
        'establishment_id' => $user->establishment_id, 'user_id' => $user->id, 'number' => $number,
        'type' => 'takeaway', 'status' => $status, 'closed_at' => $status === 'closed' ? now() : null,
    ]);
}

/** @return list<string> */
function labels(array $groups, string $group): array
{
    return array_column(collect($groups)->firstWhere('group', $group)['items'] ?? [], 'label');
}

test('la barre du haut contient le bouton du menu, la recherche, le thème et le profil', function (string $layout) {
    $this->admin->update(['preferences' => ['layout' => $layout]]);

    $this->actingAs($this->admin)->get(route('manager.dashboard'))
        ->assertOk()
        ->assertSee('data-flux-sidebar-toggle', false)
        ->assertSeeLivewire(GlobalSearch::class)
        ->assertSeeLivewire(ThemeSwitcher::class)
        ->assertSee('Rechercher une page, un article, une commande…')
        ->assertSee('Aline Admin')
        ->assertSee('Caisse fermée');
})->with(['sidebar', 'topbar']);

test('le menu latéral est repliable sur grand écran en mode menu latéral seulement', function () {
    $this->actingAs($this->admin)->get(route('manager.dashboard'))
        ->assertSee('collapsible="true"', false)
        ->assertSee('Replier ou déplier le menu latéral');

    $this->admin->update(['preferences' => ['layout' => 'topbar']]);
    $this->actingAs($this->admin->fresh())->get(route('manager.dashboard'))
        ->assertSee('collapsible="mobile"', false)
        ->assertSee('Ouvrir le menu');
});

test('la recherche trouve les pages selon les droits', function () {
    $this->actingAs($this->manager);
    $groups = Livewire::test(GlobalSearch::class)->set('query', 'vent')->instance()->results();
    expect(labels($groups, 'Pages'))->toContain('Ventes');

    $this->actingAs($this->cashier);
    $groups = Livewire::test(GlobalSearch::class)->set('query', 'vent')->instance()->results();
    expect(labels($groups, 'Pages'))->not->toContain('Ventes');

    // Les onglets de paramètres sont aussi des pages.
    $groups = Livewire::test(GlobalSearch::class)->set('query', 'mot de passe')->instance()->results();
    expect(labels($groups, 'Pages'))->toBe(['Mot de passe']);
});

test('la recherche d\'articles reste dans l\'établissement et mène au bon écran', function () {
    $this->actingAs($this->manager);
    $items = collect(Livewire::test(GlobalSearch::class)->set('query', 'broc')->instance()->results())->firstWhere('group', 'Articles')['items'];
    expect(array_column($items, 'label'))->toBe(['Brochettes de bœuf'])
        ->and($items[0]['url'])->toContain('/gerant/inventaire');

    $this->actingAs($this->cashier);
    $items = collect(Livewire::test(GlobalSearch::class)->set('query', 'BROC-9')->instance()->results())->firstWhere('group', 'Articles')['items'];
    expect($items[0]['url'])->toContain('/caisse?recherche=');
});

test('la recherche de commandes : le caissier ne voit que les siennes', function () {
    makeOrder($this->manager, 4512);
    $mine = makeOrder($this->cashier, 4513, 'open');

    $this->actingAs($this->cashier);
    $items = collect(Livewire::test(GlobalSearch::class)->set('query', 'CMD-451')->instance()->results())->firstWhere('group', 'Commandes')['items'];
    expect(array_column($items, 'label'))->toBe(['CMD-004513'])
        ->and($items[0]['url'])->toBe(route('pos', ['commande' => $mine->id]));

    $this->actingAs($this->manager);
    $items = collect(Livewire::test(GlobalSearch::class)->set('query', '451')->instance()->results())->firstWhere('group', 'Commandes')['items'];
    expect($items)->toHaveCount(2);
});

test('la recherche de personnel exige la permission', function () {
    $this->actingAs($this->manager);
    expect(labels(Livewire::test(GlobalSearch::class)->set('query', 'grâce')->instance()->results(), 'Personnel'))->toBe(['Grâce Caisse']);

    $this->actingAs($this->cashier);
    expect(labels(Livewire::test(GlobalSearch::class)->set('query', 'patrick')->instance()->results(), 'Personnel'))->toBe([]);
});

test('le sélecteur de thème enregistre les préférences', function () {
    $this->actingAs($this->cashier);

    Livewire::test(ThemeSwitcher::class)
        ->call('setTheme', 'dark')
        ->call('setAccent', 'violet');
    expect($this->cashier->fresh()->preferences)->toMatchArray(['theme' => 'dark', 'accent' => 'violet']);

    Livewire::test(ThemeSwitcher::class)->call('setLayout', 'topbar')->assertRedirect();
    expect($this->cashier->fresh()->preference('layout'))->toBe('topbar');

    // Valeurs inconnues refusées.
    Livewire::test(ThemeSwitcher::class)->call('setAccent', 'fluo')->assertHasErrors('accent');
    Livewire::test(ThemeSwitcher::class)->call('setTheme', 'neon')->assertHasErrors('theme');
});
