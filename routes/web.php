<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:owner')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::resource('materials', MaterialController::class)->except(['show']);
        Route::resource('products', ProductController::class)->except(['show']);

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('/orders/{order}/status', [OrderController::class, 'transition'])->name('orders.transition');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');

        Route::get('/print/{order}/invoice', [PrintController::class, 'invoice'])->name('print.invoice');
        Route::get('/print/{order}/card', [PrintController::class, 'card'])->name('print.card');
        Route::get('/documents', [PrintController::class, 'index'])->name('documents.index');
    });

    Route::get('/production', [ProductionController::class, 'index'])->name('production.index');
    Route::post('/production/{order}/status', [ProductionController::class, 'transition'])->name('production.transition');
    Route::post('/production/spoilage', [ProductionController::class, 'spoilage'])->name('production.spoilage');
});
