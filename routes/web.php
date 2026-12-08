<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Admin\FoodController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\HomeController;

Route::get('/', [HomeController::class, 'index'])->name('home');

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

        // Dashboard
        Route::view('/dashboard', 'admin.dashboard')
            ->name('dashboard');

        // Restaurants
        Route::get('/restaurants', function () {
            return 'Admin Restaurants';
        })->name('restaurants.index');

        // Orders
        Route::get('/orders', function () {
            return 'Admin Orders';
        })->name('orders.index');

        // Customers
        Route::get('/customers', function () {
            return 'Admin Customers';
        })->name('customers.index');

        // Couriers
        Route::get('/couriers', function () {
            return 'Admin Couriers';
        })->name('couriers.index');

        Route::get('/restaurants', [RestaurantController::class, 'index'])
            ->name('restaurants.index');

        Route::post('/restaurants', [RestaurantController::class, 'store'])
            ->name('restaurants.store');

        Route::get('/restaurants/{restaurant}/foods', [FoodController::class, 'index'])
            ->name('restaurants.foods');

        Route::post('/restaurants/{restaurant}/foods', [FoodController::class, 'store'])
            ->name('restaurants.foods.store');

        Route::get('/categories', [CategoryController::class, 'index'])
            ->name('categories.index');

        Route::post('/categories', [CategoryController::class, 'store'])
            ->name('categories.store');

        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
            ->name('categories.destroy');

        Route::delete('/restaurants/{restaurant}', [RestaurantController::class, 'destroy'])
            ->name('restaurants.destroy');

        Route::delete('/foods/{food}', [FoodController::class, 'destroy'])
            ->name('foods.destroy');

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
