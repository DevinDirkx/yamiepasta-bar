<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OwnerMenuController;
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

    Route::middleware('role:owner')->group(function () {
        Route::get('/owner/menu', [OwnerMenuController::class, 'index'])->name('owner.menu');
        Route::post('/owner/menu', [OwnerMenuController::class, 'store'])->name('owner.menu.store');
        Route::put('/owner/menu/{menuItem}', [OwnerMenuController::class, 'update'])->name('owner.menu.update');
        Route::post('/owner/staff', [OwnerMenuController::class, 'storeStaff'])->name('owner.staff.store');
    });
});
