<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryMenuController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OpeningHoursController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OwnerMenuController;
use App\Http\Controllers\OwnerRosterController;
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

        Route::middleware('restaurant.open')->group(function () {
            Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
            Route::post('/checkout/address', [CheckoutController::class, 'lookupAddress'])->name('checkout.address');
            Route::post('/checkout/delivery', [CheckoutController::class, 'calculateDelivery'])->name('checkout.delivery');
            Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        });

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    });

    Route::middleware('role:kitchen,delivery')->group(function () {
        Route::get('/staff/availability', [AvailabilityController::class, 'index'])->name('staff.availability');
        Route::post('/staff/availability', [AvailabilityController::class, 'store'])->name('staff.availability.store');
        Route::post('/staff/availability/recurring', [AvailabilityController::class, 'storeRecurring'])->name('staff.availability.recurring');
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
        Route::get('/owner/roster', [OwnerRosterController::class, 'index'])->name('owner.roster');
        Route::post('/owner/roster/generate', [OwnerRosterController::class, 'generate'])->name('owner.roster.generate');
        Route::put('/owner/roster/{workShift}', [OwnerRosterController::class, 'updateShift'])->name('owner.roster.update');
        Route::get('/owner/menu', [OwnerMenuController::class, 'index'])->name('owner.menu');
        Route::post('/owner/menu', [OwnerMenuController::class, 'store'])->name('owner.menu.store');
        Route::put('/owner/menu/{menuItem}', [OwnerMenuController::class, 'update'])->name('owner.menu.update');
        Route::post('/owner/staff', [OwnerMenuController::class, 'storeStaff'])->name('owner.staff.store');

        Route::get('/owner/opening-hours', [OpeningHoursController::class, 'index'])->name('owner.opening-hours');
        Route::put('/owner/opening-hours/week', [OpeningHoursController::class, 'updateWeek'])->name('owner.opening-hours.week');
        Route::post('/owner/opening-hours/special', [OpeningHoursController::class, 'storeSpecial'])->name('owner.opening-hours.special');
        Route::post('/owner/opening-hours/holidays/sync', [OpeningHoursController::class, 'syncHolidays'])->name('owner.opening-hours.holidays.sync');
        Route::put('/owner/opening-hours/holidays/{holiday}', [OpeningHoursController::class, 'updateHoliday'])->name('owner.opening-hours.holidays.update');

        Route::get('/owner/inventory', [InventoryController::class, 'index'])->name('owner.inventory');
        Route::post('/owner/inventory', [InventoryController::class, 'store'])->name('owner.inventory.store');
        Route::post('/owner/inventory/{ingredient}/stock', [InventoryController::class, 'addStock'])->name('owner.inventory.add-stock');
        Route::put('/owner/inventory/{ingredient}/threshold', [InventoryController::class, 'updateThreshold'])->name('owner.inventory.threshold');
        Route::post('/owner/inventory/barcode', [InventoryController::class, 'lookupBarcode'])->name('owner.inventory.barcode');

        Route::get('/owner/inventory-menu', [InventoryMenuController::class, 'index'])->name('owner.inventory-menu');
        Route::put('/owner/inventory-menu/{menuItem}', [InventoryMenuController::class, 'update'])->name('owner.inventory-menu.update');
    });
});
