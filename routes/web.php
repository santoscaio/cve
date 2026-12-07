<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Products\ProductAlertController;
use App\Http\Controllers\Products\ProductController;
use App\Http\Controllers\Telegram\TelegramSubscriptionController;
use App\Http\Controllers\Users\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/users/{user}/password', [PasswordController::class, 'edit'])->name('users.password');
    Route::put('/users/{user}/password', [PasswordController::class, 'update'])->name('users.password.update');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/telegram', [TelegramSubscriptionController::class, 'index'])->name('telegram.index');
    Route::get('/telegram/{user}', [TelegramSubscriptionController::class, 'edit'])->name('telegram.edit');
    Route::put('/telegram/{user}', [TelegramSubscriptionController::class, 'update'])->name('telegram.update');
    Route::post('/telegram/{user}/test', [TelegramSubscriptionController::class, 'test'])->name('telegram.test');
    Route::post('/telegram/{user}/report', [TelegramSubscriptionController::class, 'report'])->name('telegram.report');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::get('/products/{product}/alerts', [ProductAlertController::class, 'index'])->name('products.alerts');
    Route::get('/products/{product}/alerts/{alert}', [ProductAlertController::class, 'show'])->name('products.alerts.show');
});
