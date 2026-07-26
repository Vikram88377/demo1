<?php

use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Store Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [
    HomeController::class,
    'index',
])->name('home');

Route::get('/products/{slug}', [
    ProductController::class,
    'show',
])->name('products.show');

/*
|--------------------------------------------------------------------------
| Authenticated Customer Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Cart
    |--------------------------------------------------------------------------
    */

    Route::get('/cart', [
        CartController::class,
        'index',
    ])->name('cart.index');

    Route::post('/cart/items', [
        CartController::class,
        'store',
    ])->name('cart.items.store');

    Route::patch('/cart/items/{cartItem}', [
        CartController::class,
        'update',
    ])
        ->whereNumber('cartItem')
        ->name('cart.items.update');

    Route::delete('/cart/items/{cartItem}', [
        CartController::class,
        'destroy',
    ])
        ->whereNumber('cartItem')
        ->name('cart.items.destroy');

    Route::delete('/cart', [
        CartController::class,
        'clear',
    ])->name('cart.clear');

    /*
    |--------------------------------------------------------------------------
    | Checkout
    |--------------------------------------------------------------------------
    */

    Route::get('/checkout', [
        CheckoutController::class,
        'index',
    ])->name('checkout.index');

    Route::post('/checkout/address', [
        CheckoutController::class,
        'storeAddress',
    ])->name('checkout.address.store');

    Route::post('/checkout/place-order', [
        CheckoutController::class,
        'placeOrder',
    ])->name('checkout.place-order');

    /*
    |--------------------------------------------------------------------------
    | Razorpay Payment
    |--------------------------------------------------------------------------
    */

    Route::get('/orders/{order}/payment', [
        PaymentController::class,
        'show',
    ])
        ->whereNumber('order')
        ->name('payments.show');

    Route::post('/orders/{order}/payment/verify', [
        PaymentController::class,
        'verify',
    ])
        ->whereNumber('order')
        ->name('payments.verify');

    /*
    |--------------------------------------------------------------------------
    | Order Success
    |--------------------------------------------------------------------------
    */

    Route::get('/orders/{order}/success', [
        CheckoutController::class,
        'success',
    ])
        ->whereNumber('order')
        ->name('orders.success');

    /*
    |--------------------------------------------------------------------------
    | Order Management
    |--------------------------------------------------------------------------
    */

    Route::get('/orders', [
        OrderController::class,
        'index',
    ])->name('orders.index');

    Route::get('/orders/{order}', [
        OrderController::class,
        'show',
    ])
        ->whereNumber('order')
        ->name('orders.show');

    Route::post('/orders/{order}/cancel', [
        OrderController::class,
        'cancel',
    ])
        ->whereNumber('order')
        ->name('orders.cancel');
});

/*
|--------------------------------------------------------------------------
| Breeze Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';