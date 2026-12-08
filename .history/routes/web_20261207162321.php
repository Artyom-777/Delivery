<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;

Route::get('/', function () {
    return view('home');
})->name('home');

// Guest routes
Route::middleware('guest')->group(function () {

    Route::get('/register', [RegisterController::class, 'create'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'store'])
        ->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');
});

// Authenticated routes
Route::middleware('auth')->group(function () {

    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

    // Admin routes
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::view('/dashboard', 'admin.dashboard')
                ->name('dashboard');

                Route::get('/orders', function () {
                    return 'Admin Orders';
                })->name('orders.index');

        });

    // Courier routes
    Route::middleware('role:courier')
        ->prefix('courier')
        ->group(function () {

            Route::get('/', function () {
                return 'Courier Dashboard';
            })->name('courier.dashboard');

        });

    // Customer routes
    Route::middleware('role:customer')
        ->prefix('customer')
        ->group(function () {

            Route::get('/', function () {
                return 'Customer Dashboard';
            })->name('customer.dashboard');

        });
});
