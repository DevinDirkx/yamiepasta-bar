<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OwnerMenuController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\DeliveryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MenuController::class, 'index'])->name('menu');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:customer')->group(function () {
        Route::post('/cart/add/{menuItem}', [CartController::class, 'add'])->name('cart.add');
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::put('/cart/{menuItem}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart/{menuItem}', [CartController::class, 'remove'])->name('cart.remove');

        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout/address', [CheckoutController::class, 'lookupAddress'])->name('checkout.address');
        Route::post('/checkout/delivery', [CheckoutController::class, 'calculateDelivery'])->name('checkout.delivery');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    });

    Route::middleware('role:kitchen')->group(function () {
        Route::get('/kitchen/orders', [KitchenController::class, 'index'])->name('kitchen.orders');
        Route::put('/kitchen/orders/{order}', [KitchenController::class, 'update'])->name('kitchen.orders.update');
    });

    Route::middleware('role:delivery')->group(function () {
        Route::get('/delivery/orders', [DeliveryController::class, 'index'])->name('delivery.orders');
        Route::put('/delivery/orders/{order}', [DeliveryController::class, 'update'])->name('delivery.orders.update');
    });

    Route::middleware('role:owner')->group(function () {
        Route::get('/owner/menu', [OwnerMenuController::class, 'index'])->name('owner.menu');
        Route::post('/owner/menu', [OwnerMenuController::class, 'store'])->name('owner.menu.store');
        Route::put('/owner/menu/{menuItem}', [OwnerMenuController::class, 'update'])->name('owner.menu.update');
        Route::post('/owner/staff', [OwnerMenuController::class, 'storeStaff'])->name('owner.staff.store');
    });
});
