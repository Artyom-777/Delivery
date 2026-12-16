<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Admin\FoodController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RestaurantReviewController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\StripePaymentController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CheckoutController;
use App\Models\Delivery;
use App\Http\Controllers\Customer\OrderTrackingController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\DashboardController;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/restaurants/{restaurant}', [RestaurantController::class, 'show'])
    ->name('restaurants.show');

Route::get('/restaurants/load-more', [HomeController::class, 'loadMoreRestaurants'])
    ->name('restaurants.load-more');

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])
    ->name('stripe.webhook');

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

    Route::post('/cart/add/{food}', [CartController::class, 'add'])
        ->name('cart.add');

    Route::get('/cart', [CartController::class, 'index'])
        ->name('cart.index');

    Route::put('/cart/update/{cartItem}', [CartController::class, 'update'])
        ->name('cart.update');

    Route::delete('/cart/remove/{cartItem}', [CartController::class, 'remove'])
        ->name('cart.remove');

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

        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->name('orders.index');

        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])
            ->name('orders.show');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

    });

    // Courier routes
    Route::middleware(['auth', 'role:courier'])
    ->prefix('courier')
    ->name('courier.')
    ->group(function () {

            Route::get('/dashboard', [CourierController::class, 'index'])
                ->name('dashboard');

            Route::post('/availability', [CourierController::class, 'toggleAvailability'])
                ->name('availability');

            Route::get('/profile', [CourierController::class, 'profile'])
                ->name('profile');

            Route::put('/profile', [CourierController::class, 'updateProfile'])
                ->name('profile.update');

            Route::get('/active-delivery', [CourierController::class, 'activeDelivery'])
                ->name('active-delivery');

            Route::get('/delivery-history', [CourierController::class, 'deliveryHistory'])
                ->name('delivery-history');

            Route::post('/location', [CourierController::class, 'updateLocation'])
                ->name('location.update');

            Route::post('/offers/{offerId}/accept',[CourierController::class, 'acceptOffer'])
                ->name('offers.accept');
                
            Route::post('/offers/{offerId}/reject',[CourierController::class, 'rejectOffer'])
                ->name('offers.reject');

            Route::get('/offers/check',[CourierController::class, 'checkPendingOffer'])
                ->name('offers.check');

            Route::post('/deliveries/{delivery}/restaurant-arrived',[CourierController::class, 'restaurantArrived'])
                ->name('deliveries.restaurant-arrived');
                
            Route::post('/deliveries/{delivery}/customer-arrived',[CourierController::class, 'customerArrived'])
                ->name('deliveries.customer-arrived');

            Route::get('/deliveries/{delivery}/progress', [CourierController::class, 'deliveryProgress'])
                ->name('deliveries.progress');

            Route::post('/deliveries/{delivery}/stops/{stop}/pickup',[CourierController::class, 'confirmStopPickup'])
                ->name('deliveries.stops.pickup');

            Route::post('/deliveries/{delivery}/stops/{stop}/pickup',[CourierController::class, 'confirmStopPickup'])
                ->name('deliveries.stops.pickup');

        });

    // Customer routes
    Route::middleware('role:customer')
        ->prefix('customer')
        ->group(function () {

            Route::get('/', function () {
                return 'Customer Dashboard';
            })->name('customer.dashboard');

            Route::post('/restaurants/{restaurant}/reviews',[RestaurantReviewController::class, 'store'])
                ->name('customer.restaurants.reviews.store');

            Route::get('/checkout', [CheckoutController::class, 'index'])
                ->name('customer.checkout');
        
            Route::post('/orders', [OrderController::class, 'store'])
                ->name('customer.orders.store');

            Route::post('/orders/{order}/payment-intent',[StripePaymentController::class, 'createIntent'])
                ->name('customer.orders.payment-intent');

            Route::post('/checkout/delivery-fee',[CheckoutController::class, 'calculateDeliveryFee'])
                ->name('customer.checkout.delivery-fee');

            Route::get('/orders/{order}/tracking', [\App\Http\Controllers\Customer\OrderTrackingController::class,'show'])
                ->name('orders.tracking');

            Route::get('/orders/{order}/tracking/location', [\App\Http\Controllers\Customer\OrderTrackingController::class,'location'])
                ->name('orders.tracking.location');

            Route::post('/orders/{order}/confirm-received',[OrderTrackingController::class, 'confirmReceived'])
                ->name('orders.confirm-received');

        });
});
