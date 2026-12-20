<?php

use App\Http\Controllers\{AccountController, AdminController, AuthController, CatalogController, MessagesController, SellerController, TradeController};
use App\Http\Middleware\RequirePhone;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/buy', [CatalogController::class, 'browse']);
Route::get('/products/{listing}', [CatalogController::class, 'show'])->whereNumber('listing');
Route::get('/listing-images/{image}', [CatalogController::class, 'image']);
Route::get('/sellers/{username}', [CatalogController::class, 'seller']);
Route::get('/compare', [CatalogController::class, 'compare']);
Route::get('/impact', [AccountController::class, 'impact']);
Route::get('/sell/info', [SellerController::class, 'info']);
Route::post('/products/{listing}/{kind}', [CatalogController::class, 'toggle'])->whereNumber('listing')->whereIn('kind', ['saved', 'compare'])->middleware('throttle:60,1,toggle');

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'loginPage')->name('login');
    Route::post('/login', 'login')->middleware('throttle:8,1,login');
    Route::get('/register', 'registerPage');
    Route::post('/register', 'register')->middleware('throttle:8,1,register');
    Route::get('/forgot-password', 'forgotPage')->name('password.request');
    Route::post('/forgot-password', 'forgot')->middleware('throttle:5,1,forgot-password');
    Route::get('/reset-password/{token}', 'resetPage')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:5,1,reset-password');
    Route::get('/auth/{provider}', 'socialRedirect')->whereIn('provider', ['google','facebook'])->middleware('throttle:15,1,social');
    Route::get('/auth/{provider}/callback', 'socialCallback')->whereIn('provider', ['google','facebook'])->middleware('throttle:15,1,social-callback');
});
Route::middleware(['auth','role:buyer,seller,admin'])->controller(AuthController::class)->group(function () {
    Route::get('/verify-email', 'verifyPage')->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', 'verify')->name('verification.verify')->middleware(['signed','throttle:6,1,verify-email']);
    Route::post('/verify-email', 'resend')->middleware('throttle:6,1,verify-email-resend');
    Route::get('/verify-phone', 'phonePage')->middleware('verified');
    Route::post('/verify-phone/send', 'sendCode')->middleware(['verified','throttle:5,10,otp-send']);
    Route::post('/verify-phone', 'confirmCode')->middleware(['verified','throttle:12,10,otp-confirm']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::middleware(['auth','verified','role:buyer,seller,admin',RequirePhone::class])->group(function () {
    Route::get('/account', [AccountController::class, 'index']);
    Route::get('/account/avatar', [AccountController::class, 'avatar']);
    Route::post('/account/profile', [AccountController::class, 'profile'])->middleware('throttle:12,1,profile');
    Route::post('/account/password', [AccountController::class, 'password'])->middleware('throttle:6,1,password');
    Route::post('/account/payment-methods', [AccountController::class, 'method']);
    Route::delete('/account/payment-methods/{method}', [AccountController::class, 'removeMethod'])->whereNumber('method');
    Route::post('/account/support', [AccountController::class, 'support'])->middleware('throttle:6,10,support');
    Route::post('/account/notifications/read', [AccountController::class, 'readNotifications']);
    Route::post('/sell/enroll', [SellerController::class, 'enroll'])->middleware('role:buyer');
    Route::get('/wallet', [AccountController::class, 'wallet']);
    Route::post('/wallet/top-up', [AccountController::class, 'topUp'])->middleware('throttle:8,1,top-up');
    Route::get('/saved', [CatalogController::class, 'saved']);
    Route::delete('/search/history', [CatalogController::class, 'clearSearch']);
    Route::post('/products/{listing}/report', [CatalogController::class, 'report'])->whereNumber('listing')->middleware('throttle:6,10,report');
    Route::post('/products/{listing}/contact', [MessagesController::class, 'open'])->whereNumber('listing')->middleware('throttle:20,1,contact');
    Route::get('/messages/{conversation?}', [MessagesController::class, 'index'])->whereNumber('conversation');
    Route::get('/messages/{conversation}/poll', [MessagesController::class, 'poll'])->middleware('throttle:30,1,message-poll');
    Route::post('/messages/{conversation}', [MessagesController::class, 'send'])->middleware('throttle:30,1,message-send');
    Route::patch('/messages/{conversation}/status', [MessagesController::class, 'status']);
    Route::get('/cart', [TradeController::class, 'cart']);
    Route::post('/cart/{listing}', [TradeController::class, 'add'])->whereNumber('listing');
    Route::delete('/cart/{listing}', [TradeController::class, 'remove'])->whereNumber('listing');
    Route::post('/checkout', [TradeController::class, 'checkout'])->middleware('throttle:12,1,checkout');
    Route::get('/orders', [TradeController::class, 'orders']);
    Route::get('/orders/{order}', [TradeController::class, 'show']);
    Route::post('/orders/{order}/simulate', [TradeController::class, 'simulate'])->middleware('throttle:20,1,simulate');
    Route::post('/orders/{order}/gateway', [TradeController::class, 'gateway'])->middleware('throttle:8,1,gateway');
    Route::post('/orders/{order}/verify', [TradeController::class, 'verify'])->middleware('throttle:12,1,payment-verify');
    Route::post('/order-items/{item}/complete', [TradeController::class, 'complete']);
    Route::post('/order-items/{item}/review', [TradeController::class, 'review']);
});

Route::middleware(['auth','verified','role:seller',RequirePhone::class])->group(function () {
    Route::get('/sell', [SellerController::class, 'index']);
    Route::get('/sell/new', [SellerController::class, 'create']);
    Route::post('/sell', [SellerController::class, 'store'])->middleware('throttle:12,1,sell');
    Route::get('/sell/{listing}', [SellerController::class, 'edit']);
    Route::patch('/sell/{listing}', [SellerController::class, 'update']);
    Route::delete('/sell/{listing}', [SellerController::class, 'destroy']);
    Route::patch('/sell/{listing}/status', [SellerController::class, 'status']);
    Route::post('/order-items/{item}/ship', [TradeController::class, 'ship']);
});
Route::prefix('admin')->middleware(['auth','verified','role:admin',RequirePhone::class])->controller(AdminController::class)->group(function () {
    Route::get('/{section?}', 'index')->whereIn('section', ['overview','users','listings','references','categories','reports','orders','payments','ledger','support','audit']);
    Route::patch('/users/{member}', 'user');
    Route::patch('/listings/{listing}', 'listing');
    Route::post('/categories/{category?}', 'category');
    Route::post('/references', 'reference');
    Route::post('/references/preview', 'preview');
    Route::post('/references/import', 'import')->block(30, 10);
    Route::patch('/references/{profile}', 'deactivate');
    Route::patch('/reports/{report}', 'report');
    Route::patch('/support/{ticket}', 'support');
});
