<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StoreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/catalog', [StoreController::class, 'catalog'])->name('catalog');
Route::get('/items/{product}', [StoreController::class, 'item'])->name('item');
Route::view('/about', 'about')->name('about');
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/{product}', [CartController::class, 'change'])->name('cart.change')->withTrashed()->block();

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:10,1')->block();
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:8,1')->block();
    Route::view('/password/forgot', 'auth.forgot')->name('password.request');
    Route::post('/password/forgot', [AccountController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/password/reset/{token}', fn (Request $request, string $token) => view('auth.reset', ['token' => $token, 'email' => $request->query('email')]))->name('password.reset');
    Route::post('/password/reset', [AccountController::class, 'reset'])->middleware('throttle:8,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout')->block();
    Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
    Route::post('/profile', [AccountController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [AccountController::class, 'changePassword'])->middleware('throttle:8,1')->name('profile.password');
    Route::get('/avatars/{user}', [AccountController::class, 'avatar'])->name('avatar');

    Route::middleware('role:customer')->group(function () {
        Route::get('/favorites', [StoreController::class, 'favorites'])->name('favorites');
        Route::post('/favorites/{product}', [StoreController::class, 'favorite'])->name('favorites.change');
        Route::post('/reviews/{product}', [StoreController::class, 'review'])->name('reviews.save');
        Route::get('/checkout', fn () => redirect()->route('cart', ['checkout' => 1]))->name('checkout.start');
        Route::post('/checkout/quote', [CartController::class, 'quote'])->name('checkout.quote');
        Route::post('/checkout', [CartController::class, 'place'])->name('checkout.place')->block();
    });

    Route::prefix('staff')->name('staff.')->middleware('role:manager,admin')->group(function () {
        Route::get('/orders', [StaffController::class, 'orders'])->name('orders');
        Route::post('/orders/{order}/status', [StaffController::class, 'status'])->name('orders.status');
        Route::post('/orders/{order}/contact', [StaffController::class, 'contact'])->middleware('throttle:12,1')->name('orders.contact');

        Route::middleware('role:admin')->group(function () {
            Route::get('/catalog', [StaffController::class, 'catalog'])->name('catalog');
            Route::post('/products/{product?}', [StaffController::class, 'product'])->name('product');
            Route::delete('/products/{product}', [StaffController::class, 'deleteProduct'])->name('product.delete');
            Route::post('/categories', [StaffController::class, 'category'])->name('category');
            Route::get('/controls', [StaffController::class, 'controls'])->name('controls');
            Route::post('/roles/{user}', [StaffController::class, 'role'])->name('role');
            Route::post('/promocodes/{promocode?}', [StaffController::class, 'promocode'])->name('promocode');
            Route::post('/reviews/{review}', [StaffController::class, 'review'])->name('review');
        });
    });
});
