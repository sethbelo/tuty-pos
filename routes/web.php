<?php

use App\Http\Controllers\PrintController;
use App\Http\Controllers\Service\PushSubscriptionController;
use App\Livewire\Actions\Logout;
use App\Livewire\Manager;
use App\Livewire\Pos;
use App\Livewire\Service;
use App\Livewire\Settings;
use App\Models\Establishment;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect(auth()->user()->homeRoute()) : view('welcome');
})->name('home');

// Connexion du personnel de service par code PIN, sur un appareil de l'établissement.
Route::livewire('service/code/{establishment:slug}', Service\PinLogin::class)->name('service.pin');

Route::middleware(['auth', 'active'])->group(function () {
    // Écrans de service : serveurs et serveuses, cuisine.
    Route::livewire('service/salle', Service\Waiter::class)->name('service.waiter');
    Route::livewire('service/cuisine', Service\Kitchen::class)->name('service.kitchen');
    // Notifications push de cet appareil (écran cuisine ou salle).
    Route::post('service/push', [PushSubscriptionController::class, 'store'])->middleware('throttle:30,1')->name('service.push.store');
    Route::delete('service/push', [PushSubscriptionController::class, 'destroy'])->middleware('throttle:30,1')->name('service.push.destroy');
    Route::post('service/quitter', function () {
        $device = session('service_device');
        // L'appareil ne reçoit plus les alertes de la personne qui s'en va.
        if ($hash = session('push_endpoint_hash')) {
            PushSubscription::where('endpoint_hash', $hash)->where('user_id', auth()->id())->delete();
        }
        auth()->logout();
        session()->invalidate();
        session()->regenerateToken();
        $establishment = $device ? Establishment::find($device) : null;

        return redirect($establishment ? route('service.pin', $establishment->slug) : '/');
    })->name('service.leave');

    Route::get('dashboard', fn () => redirect(auth()->user()->homeRoute()))->name('dashboard');
    // Paramètres à onglets (?onglet=devise, utilisateurs, apparence…).
    Route::livewire('parametres', Settings\Index::class)->name('settings');
    Route::redirect('profil', '/parametres?onglet=informations')->name('profile');

    Route::post('deconnexion', function (Logout $logout) {
        $logout();

        return redirect('/');
    })->name('logout');

    // Caisse : caissiers, gérants et administrateurs.
    Route::middleware('role:cashier')->group(function () {
        Route::livewire('caisse', Pos\Terminal::class)->name('pos');
        Route::livewire('caisse/session', Pos\CashRegister::class)->name('pos.session');
        Route::livewire('caisse/commandes', Pos\MyOrders::class)->name('pos.orders');
    });

    // Portail gérant (les administrateurs y ont aussi accès).
    Route::middleware('role:manager')->prefix('gerant')->name('manager.')->group(function () {
        Route::livewire('/', Manager\Dashboard::class)->name('dashboard');
        Route::livewire('ventes', Manager\Sales::class)->name('sales');
        Route::livewire('ventes/{order}', Manager\OrderShow::class)->name('orders.show');
        Route::livewire('paiements', Manager\Payments::class)->name('payments');
        Route::livewire('inventaire', Manager\Inventory::class)->name('inventory');
        Route::livewire('mouvements', Manager\StockMovements::class)->name('movements');
        Route::livewire('categories', Manager\Categories::class)->name('categories');
        Route::livewire('espace', Manager\Floor::class)->name('floor');
        Route::livewire('personnel', Manager\Staff::class)->name('staff');
        Route::livewire('clotures', Manager\CashSessions::class)->name('cash-sessions');
        Route::livewire('rapports', Manager\Reports::class)->name('reports');
    });

    // Administration de l'établissement.
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::redirect('etablissement', '/parametres?onglet=etablissement')->name('establishment');
    });

    // Documents imprimables (ticket 58/80 mm ou A4 : ?format=58|80|a4).
    Route::prefix('imprimer')->name('print.')->controller(PrintController::class)->group(function () {
        Route::get('recu/{order}', 'receipt')->name('receipt');
        Route::get('commande/{order}', 'order')->name('order');
        Route::get('paiement/{payment}', 'payment')->name('payment');
        Route::get('cloture/{cashSession}', 'cashSession')->name('cash-session');
        Route::get('facture/{order}', 'invoice')->name('invoice');
        Route::get('devis/{order}', 'quote')->name('quote');

        Route::middleware('role:manager')->group(function () {
            Route::get('ventes', 'sales')->name('sales');
            Route::get('paiements', 'payments')->name('payments');
            Route::get('inventaire', 'inventory')->name('inventory');
            Route::get('mouvements', 'movements')->name('movements');
            Route::get('statistiques', 'stats')->middleware('can:reports.view')->name('stats');
        });
    });
});

require __DIR__.'/auth.php';
