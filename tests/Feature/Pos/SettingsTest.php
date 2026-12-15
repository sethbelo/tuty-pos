<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Livewire\Manager\Staff;
use App\Livewire\Pos\CashRegister;
use App\Livewire\Pos\Terminal;
use App\Livewire\Settings;
use App\Models\Establishment;
use App\Models\ExchangeRate;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create(['currency' => 'FC', 'currency_code' => 'CDF', 'currency_decimals' => 0]);
    $this->admin = User::factory()->admin()->of($this->establishment)->create();
    $this->manager = User::factory()->manager()->of($this->establishment)->create();
    $this->cashier = User::factory()->cashier()->of($this->establishment)->create();
    $this->burger = Product::factory()->create(['establishment_id' => $this->establishment->id, 'name' => 'Burger', 'price' => 5000, 'stock_quantity' => 10]);
});

test('les onglets dépendent du rôle et des permissions', function () {
    $this->actingAs($this->cashier);
    $cashierTabs = array_keys(Livewire::test(Settings\Index::class)->instance()->tabs());
    expect($cashierTabs)->toBe(['apparence', 'profil', 'informations', 'securite']);

    // Un onglet interdit dans l'URL renvoie au premier onglet autorisé.
    Livewire::withQueryParams(['onglet' => 'api'])->test(Settings\Index::class)->assertSet('tab', 'apparence');

    $this->actingAs($this->manager);
    expect(array_keys(Livewire::test(Settings\Index::class)->instance()->tabs()))
        ->toBe(['devise', 'utilisateurs', 'apparence', 'profil', 'informations', 'securite']);

    $this->actingAs($this->admin);
    expect(Livewire::test(Settings\Index::class)->instance()->tabs())->toHaveCount(9);
});

test('chaque onglet s\'affiche pour l\'administrateur', function (string $tab, string $text) {
    $this->actingAs($this->admin)
        ->get(route('settings', ['onglet' => $tab]))
        ->assertOk()
        ->assertSee($text);
})->with([
    ['etablissement', 'Informations légales'],
    ['devise', 'Taux de change'],
    ['utilisateurs', 'Permissions par rôle'],
    ['documents', 'Numérotation'],
    ['api', 'API de taux de change'],
    ['apparence', 'Couleur de l\'application'],
    ['profil', 'Page d\'accueil'],
    ['informations', 'Informations personnelles'],
    ['securite', 'Mot de passe actuel'],
]);

test('un caissier ne peut pas ouvrir un onglet d\'administration', function () {
    $this->actingAs($this->cashier);
    Livewire::test(Settings\Establishment::class)->assertForbidden();
    Livewire::test(Settings\Integrations::class)->assertForbidden();
    Livewire::test(Settings\Currency::class)->assertForbidden();
});

test('l\'administrateur change la devise et fixe le cours du dollar', function () {
    $this->actingAs($this->admin);

    Livewire::test(Settings\Currency::class)
        ->set('currency_code', 'XAF')
        ->assertSet('currency', 'FCFA')
        ->set('currency_code', 'CDF')
        ->assertSet('currency', 'FC')
        ->call('saveCurrency')
        ->assertHasNoErrors()
        ->set('secondary_currency', 'USD')
        ->set('exchange_rate', '2850')
        ->set('show_secondary_currency', true)
        ->set('accept_secondary_payments', true)
        ->call('saveRate')
        ->assertHasNoErrors();

    $e = $this->establishment->fresh();
    expect((float) $e->exchange_rate)->toBe(2850.0)
        ->and($e->hasSecondaryCurrency())->toBeTrue()
        ->and($e->fromSecondary(10))->toBe(28500.0)
        ->and(money_secondary(28500, $e))->toBe('≈ 10,00 $')
        ->and(ExchangeRate::where('establishment_id', $e->id)->count())->toBe(1)
        ->and(ExchangeRate::first()->source)->toBe('manual');

    // Un taux nul est refusé ; la devise secondaire doit différer de la principale.
    Livewire::test(Settings\Currency::class)->set('exchange_rate', '0')->call('saveRate')->assertHasErrors('exchange_rate');
    Livewire::test(Settings\Currency::class)->set('secondary_currency', 'CDF')->call('saveRate')->assertHasErrors('secondary_currency');
});

test('le taux du marché est récupéré via l\'API puis enregistré comme tel', function () {
    Http::fake(['open.er-api.com/*' => Http::response(['result' => 'success', 'rates' => ['CDF' => 2875.5, 'EUR' => 0.92]])]);
    $this->establishment->update(['secondary_currency' => 'USD']);
    $this->actingAs($this->admin);

    Livewire::test(Settings\Currency::class)
        ->call('fetchMarketRate')
        ->assertHasNoErrors()
        ->assertSet('exchange_rate', '2875.5')
        ->call('saveRate')
        ->assertHasNoErrors();

    Http::assertSent(fn ($request) => $request->url() === 'https://open.er-api.com/v6/latest/USD');
    expect((float) $this->establishment->fresh()->exchange_rate)->toBe(2875.5)
        ->and(ExchangeRate::latest('id')->first()->source)->toBe('api');
});

test('une panne de l\'API de change affiche une erreur sans modifier le taux', function () {
    Http::fake(['*' => Http::response('erreur', 500)]);
    $this->establishment->update(['secondary_currency' => 'USD', 'exchange_rate' => 2800]);
    $this->actingAs($this->admin);

    Livewire::test(Settings\Currency::class)->call('fetchMarketRate')->assertHasErrors('exchange_rate');
    expect((float) $this->establishment->fresh()->exchange_rate)->toBe(2800.0);
});

test('la commande planifiée met à jour les établissements en mode automatique', function () {
    Http::fake(['*' => Http::response(['rates' => ['CDF' => 2900]])]);
    $this->establishment->update(['secondary_currency' => 'USD', 'exchange_rate' => 2800, 'exchange_rate_mode' => 'auto']);
    $manual = Establishment::factory()->create(['currency_code' => 'CDF', 'secondary_currency' => 'USD', 'exchange_rate' => 2700, 'exchange_rate_mode' => 'manual']);

    $this->artisan('tuty:taux-de-change')->assertSuccessful();

    expect((float) $this->establishment->fresh()->exchange_rate)->toBe(2900.0)
        ->and((float) $manual->fresh()->exchange_rate)->toBe(2700.0);
});

test('le gérant peut modifier le taux mais pas la devise principale', function () {
    $this->actingAs($this->manager);

    Livewire::test(Settings\Currency::class)
        ->set('secondary_currency', 'USD')
        ->set('exchange_rate', '2860')
        ->call('saveRate')
        ->assertHasNoErrors()
        ->call('saveCurrency')
        ->assertForbidden();

    expect((float) $this->establishment->fresh()->exchange_rate)->toBe(2860.0);
});

test('les permissions d\'un rôle s\'appliquent en caisse', function () {
    // L'administrateur retire « remise » et « annuler » aux caissiers.
    $this->actingAs($this->admin);
    Livewire::test(Settings\Users::class)
        ->set('matrix.cashier', [Permission::PosOnAccount->value])
        ->call('savePermissions')
        ->assertHasNoErrors();

    expect($this->cashier->fresh()->hasPermission(Permission::PosDiscount))->toBeFalse()
        ->and($this->cashier->fresh()->hasPermission(Permission::PosOnAccount))->toBeTrue()
        ->and($this->manager->fresh()->hasPermission(Permission::PosDiscount))->toBeTrue();

    $this->actingAs($this->cashier->fresh());
    $pos = Livewire::test(Terminal::class)->call('newTakeaway')->call('addProduct', $this->burger->id);
    $pos->set('discount', '1000')->call('applyDiscount')->call('cancelOrder');

    $order = Order::firstOrFail();
    expect((float) $order->discount)->toBe(0.0)
        ->and($order->isOpen())->toBeTrue();
});

test('une permission réservée à un rôle supérieur ne peut pas être accordée', function () {
    $this->actingAs($this->admin);
    Livewire::test(Settings\Users::class)
        ->set('matrix.cashier', [Permission::StockManage->value, Permission::SettingsManage->value, Permission::PosDiscount->value])
        ->call('savePermissions');

    expect($this->establishment->fresh()->role_permissions['cashier'])->toBe([Permission::PosDiscount->value]);

    // Le gérant ne peut pas modifier la grille des rôles.
    $this->actingAs($this->manager);
    Livewire::test(Settings\Users::class)->call('savePermissions')->assertForbidden();
});

test('l\'administrateur personnalise les permissions d\'un compte', function () {
    $this->actingAs($this->admin);

    Livewire::test(Staff::class)
        ->call('edit', $this->cashier->id)
        ->set('customPermissions', true)
        ->set('userPermissions', [Permission::PosCancel->value])
        ->set('job_title', 'Serveuse')
        ->call('save')
        ->assertHasNoErrors();

    $cashier = $this->cashier->fresh();
    expect($cashier->permissions)->toBe([Permission::PosCancel->value])
        ->and($cashier->job_title)->toBe('Serveuse')
        ->and($cashier->hasPermission(Permission::PosCancel))->toBeTrue()
        ->and($cashier->hasPermission(Permission::PosDiscount))->toBeFalse();

    // Revenir aux permissions du rôle.
    Livewire::test(Staff::class)->call('edit', $cashier->id)->set('customPermissions', false)->call('save');
    expect($cashier->fresh()->permissions)->toBeNull()
        ->and($cashier->fresh()->hasPermission(Permission::PosDiscount))->toBeTrue();
});

test('sans la permission, le gérant ne voit ni le stock modifiable ni les rapports', function () {
    $this->establishment->update(['role_permissions' => ['manager' => [Permission::StaffManage->value], 'cashier' => Permission::defaultsFor(Role::Cashier)]]);
    $this->actingAs($this->manager->fresh());

    $this->get(route('manager.reports'))->assertForbidden();
    $this->get(route('print.stats'))->assertForbidden();
    $this->get(route('manager.inventory'))->assertOk()->assertDontSee('wire:click="create"', false);
});

test('un client peut payer en dollars au taux du jour', function () {
    $this->establishment->update(['secondary_currency' => 'USD', 'exchange_rate' => 2850, 'accept_secondary_payments' => true, 'show_secondary_currency' => true]);
    $this->actingAs($this->cashier);

    Livewire::test(CashRegister::class)->set('openingFloat', '0')->call('open');
    $pos = Livewire::test(Terminal::class)->call('newTakeaway')->call('addProduct', $this->burger->id); // 5 000 FC

    $pos->call('openPayment')
        ->set('payMethod', 'cash')
        ->set('payCurrency', 'secondary')
        ->assertSet('payAmount', '1.76') // 5 000 / 2 850 arrondi au cent supérieur
        ->set('payAmount', '2')
        ->call('pay')
        ->assertHasNoErrors();

    $payment = Payment::firstOrFail();
    expect($payment->currency)->toBe('USD')
        ->and((float) $payment->foreign_amount)->toBe(2.0)
        ->and((float) $payment->exchange_rate)->toBe(2850.0)
        ->and((float) $payment->tendered)->toBe(5700.0)
        ->and((float) $payment->amount)->toBe(5000.0)
        ->and((float) $payment->change)->toBe(700.0)
        ->and($payment->order->fresh()->isOpen())->toBeFalse();

    $this->get(route('print.receipt', $payment->order))->assertOk()->assertSee('2,00')->assertSee('Équivalent');
});

test('le paiement en dollars est refusé quand il n\'est pas activé', function () {
    $this->establishment->update(['secondary_currency' => 'USD', 'exchange_rate' => 2850, 'accept_secondary_payments' => false]);
    $this->actingAs($this->cashier);

    Livewire::test(CashRegister::class)->set('openingFloat', '0')->call('open');
    Livewire::test(Terminal::class)->call('newTakeaway')->call('addProduct', $this->burger->id)
        ->call('openPayment')->set('payCurrency', 'secondary')->set('payAmount', '2')->call('pay')
        ->assertHasErrors('payAmount');

    expect(Payment::count())->toBe(0);
});

test('les clés d\'API sont chiffrées et jamais renvoyées au navigateur', function () {
    $this->actingAs($this->admin);

    Livewire::test(Settings\Integrations::class)
        ->set('config.mobile_money_provider', 'mpesa')
        ->set('secrets.mobile_money_key', 'cle-secrete-123')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('secrets.mobile_money_key', '');

    $raw = DB::table('establishments')->where('id', $this->establishment->id)->value('integrations');
    expect($raw)->not->toContain('cle-secrete-123')
        ->and($this->establishment->fresh()->integration('mobile_money_key'))->toBe('cle-secrete-123');

    // Champ laissé vide : la clé est conservée ; elle n'apparaît pas dans la page.
    Livewire::test(Settings\Integrations::class)->call('save')->assertDontSee('cle-secrete-123');
    expect($this->establishment->fresh()->integration('mobile_money_key'))->toBe('cle-secrete-123');

    // Effacement explicite.
    Livewire::test(Settings\Integrations::class)->set('clear.mobile_money_key', true)->call('save');
    expect($this->establishment->fresh()->integration('mobile_money_key'))->toBeNull();

    // L'API de change doit être en https.
    Livewire::test(Settings\Integrations::class)->set('config.exchange_api_url', 'http://exemple.test/{base}')->call('save')->assertHasErrors('config.exchange_api_url');
});

test('les préférences d\'apparence s\'appliquent à l\'interface', function () {
    $this->actingAs($this->cashier);

    Livewire::test(Settings\Appearance::class)
        ->set('theme', 'dark')
        ->set('accent', 'emerald')
        ->set('layout', 'topbar')
        ->set('density', 'compact')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('settings', ['onglet' => 'apparence']));

    $this->get(route('pos'))
        ->assertOk()
        ->assertSee('data-accent="emerald"', false)
        ->assertSee('font-size: 15px', false);

    Livewire::test(Settings\Appearance::class)->set('accent', 'fluo')->call('save')->assertHasErrors('accent');
});

test('le profil enregistre le poste et la page d\'accueil', function () {
    $this->actingAs($this->manager);

    Livewire::test(Settings\Profile::class)->set('job_title', 'Responsable de salle')->set('home', 'pos')->call('save')->assertHasNoErrors();

    expect($this->manager->fresh()->job_title)->toBe('Responsable de salle');
    $this->get(route('dashboard'))->assertRedirect(route('pos'));

    // Un caissier ne peut pas choisir le tableau de bord.
    $this->actingAs($this->cashier);
    Livewire::test(Settings\Profile::class)->set('home', 'manager')->call('save')->assertHasErrors('home');
});

test('les factures et devis reprennent la numérotation et les mentions', function () {
    $this->actingAs($this->admin);

    Livewire::test(Settings\Documents::class)
        ->set('invoice.invoice_prefix', 'F2026-')
        ->set('invoice.quote_prefix', 'D-')
        ->set('invoice.number_padding', 4)
        ->set('invoice.quote_validity_days', 15)
        ->set('invoice.bank_details', 'Banque Test · 0001')
        ->call('save')
        ->assertHasNoErrors();

    $order = Order::create(['establishment_id' => $this->establishment->id, 'user_id' => $this->admin->id, 'number' => 42, 'type' => 'takeaway', 'status' => 'closed', 'closed_at' => now()]);

    expect($order->invoiceNumber())->toBe('F2026-0042')->and($order->quoteNumber())->toBe('D-0042');

    $this->get(route('print.invoice', $order))->assertOk()->assertSee('Facture N° F2026-0042')->assertSee('Banque Test · 0001');
    $this->get(route('print.quote', $order))->assertOk()->assertSee('Devis N° D-0042')->assertSee(now()->addDays(15)->format('d/m/Y'));

    Livewire::test(Settings\Documents::class)->set('invoice.invoice_prefix', 'F 2026')->call('save')->assertHasErrors('invoice.invoice_prefix');

    $order->update(['status' => 'cancelled']);
    $this->get(route('print.invoice', $order))->assertNotFound();
});

test('l\'onglet établissement enregistre l\'identité', function () {
    $this->actingAs($this->admin);

    Livewire::test(Settings\Establishment::class)
        ->set('name', 'Le Nouveau Baobab')
        ->set('tax_id', 'NIF-123')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->establishment->fresh()->name)->toBe('Le Nouveau Baobab')
        ->and($this->establishment->fresh()->tax_id)->toBe('NIF-123');
});
