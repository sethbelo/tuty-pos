<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashSessionController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

/*
 * API de la caisse mobile TUTY POS (application Flutter).
 * Authentification par jeton Sanctum : Authorization: Bearer <jeton>.
 */
Route::prefix('v1')->name('api.')->group(function () {
    Route::middleware('throttle:20,1')->group(function () {
        Route::post('auth/login', [AuthController::class, 'login'])->name('login');
        Route::post('auth/pin', [AuthController::class, 'pin'])->name('pin');
    });

    Route::middleware(['auth:sanctum', 'api.cashier', 'throttle:240,1'])->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('catalog', [CatalogController::class, 'catalog'])->name('catalog');
        Route::get('catalog/scan', [CatalogController::class, 'scan'])->name('catalog.scan');
        Route::get('floor', [CatalogController::class, 'floor'])->name('floor');

        Route::get('cash-session', [CashSessionController::class, 'show'])->name('cash-session');
        Route::post('cash-session', [CashSessionController::class, 'open'])->name('cash-session.open');
        Route::post('cash-session/close', [CashSessionController::class, 'close'])->name('cash-session.close');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/items', [OrderController::class, 'addItem'])->name('orders.items.store');
        Route::patch('orders/{order}/items/{item}', [OrderController::class, 'updateItem'])->name('orders.items.update');
        Route::delete('orders/{order}/items/{item}', [OrderController::class, 'removeItem'])->name('orders.items.destroy');
        Route::patch('orders/{order}/guests', [OrderController::class, 'guests'])->name('orders.guests');
        Route::post('orders/{order}/discount', [OrderController::class, 'discount'])->name('orders.discount');
        Route::post('orders/{order}/kitchen', [OrderController::class, 'sendToKitchen'])->name('orders.kitchen');
        Route::post('orders/{order}/payments', [OrderController::class, 'pay'])->name('orders.pay');
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    });
});
