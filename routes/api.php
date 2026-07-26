<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\RazorpayWebhookController;
use App\Http\Controllers\Api\V1\PaymentController;
Route::prefix('v1')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Public Authentication Routes
    |--------------------------------------------------------------------------
    */
    Route::post('/webhooks/razorpay', [
    RazorpayWebhookController::class,
    'handle',
])->name('api.webhooks.razorpay');  

    Route::prefix('auth')->group(function () {
        Route::post('/register', [
            AuthController::class,
            'register',
        ])->name('api.auth.register');

        Route::post('/login', [
            AuthController::class,
            'login',
        ])->name('api.auth.login');
    });

    /*
    |--------------------------------------------------------------------------
    | Public Product Routes
    |--------------------------------------------------------------------------
    */

    Route::get('/products', [
        ProductController::class,
        'index',
    ])->name('api.products.index');

    Route::get('/products/{product}', [
        ProductController::class,
        'show',
    ])
        ->whereNumber('product')
        ->name('api.products.show');

    /*
    |--------------------------------------------------------------------------
    | Protected Customer Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')->group(function () {
        /*
        |--------------------------------------------------------------------------
        | Authentication
        |--------------------------------------------------------------------------
        */

        Route::get('/auth/profile', [
            AuthController::class,
            'profile',
        ])->name('api.auth.profile');

        Route::post('/auth/logout', [
            AuthController::class,
            'logout',
        ])->name('api.auth.logout');

        Route::post('/auth/logout-all', [
            AuthController::class,
            'logoutAll',
        ])->name('api.auth.logout-all');

        /*
        |--------------------------------------------------------------------------
        | Cart
        |--------------------------------------------------------------------------
        */

        Route::get('/cart', [
            CartController::class,
            'index',
        ])->name('api.cart.index');

        Route::post('/cart/items', [
            CartController::class,
            'store',
        ])->name('api.cart.items.store');

        Route::patch('/cart/items/{cartItem}', [
            CartController::class,
            'update',
        ])
            ->whereNumber('cartItem')
            ->name('api.cart.items.update');

        Route::delete('/cart/items/{cartItem}', [
            CartController::class,
            'destroy',
        ])
            ->whereNumber('cartItem')
            ->name('api.cart.items.destroy');

        Route::delete('/cart', [
            CartController::class,
            'clear',
        ])->name('api.cart.clear');

        /*
        |--------------------------------------------------------------------------
        | Checkout
        |--------------------------------------------------------------------------
        */

        Route::post('/checkout', [
            CheckoutController::class,
            'store',
        ])->name('api.checkout.store');

        /*
        |--------------------------------------------------------------------------
        | Orders
        |--------------------------------------------------------------------------
        */

        Route::get('/orders', [
            OrderController::class,
            'index',
        ])->name('api.orders.index');

        Route::get('/orders/{order}', [
            OrderController::class,
            'show',
        ])
            ->whereNumber('order')
            ->name('api.orders.show');

        Route::post('/orders/{order}/cancel', [
            OrderController::class,
            'cancel',
        ])
            ->whereNumber('order')
            ->name('api.orders.cancel');


            Route::post(
    '/orders/{order}/payments/razorpay',
    [
        PaymentController::class,
        'create',
    ]
)
    ->whereNumber('order')
    ->name('api.payments.razorpay.create');

Route::post(
    '/orders/{order}/payments/razorpay/verify',
    [
        PaymentController::class,
        'verify',
    ]
)
    ->whereNumber('order')
    ->name('api.payments.razorpay.verify');
    });
});