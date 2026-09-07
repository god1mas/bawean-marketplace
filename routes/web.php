<?php

use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\PublicMarketplaceController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SellerProfileController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicMarketplaceController::class, 'home'])->name('home');

Route::get('/umkm', [PublicMarketplaceController::class, 'umkm'])->name('marketplace.umkm');
Route::get('/pasar', [PublicMarketplaceController::class, 'pasar'])->name('marketplace.pasar');
Route::get('/cari', [PublicMarketplaceController::class, 'search'])->name('marketplace.search');
Route::get('/produk/{slug}', [PublicMarketplaceController::class, 'product'])
    ->where('slug', '[A-Za-z0-9-]+')->name('marketplace.product');
Route::get('/penjual/{slug}', [PublicMarketplaceController::class, 'seller'])
    ->where('slug', '[A-Za-z0-9-]+')->name('marketplace.seller');

Route::middleware('guest')->group(function () {
    Route::get('/lupa-password', [PasswordRecoveryController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [PasswordRecoveryController::class, 'request'])->middleware('throttle:recovery-request')->name('password.send');
    Route::get('/reset-password', [PasswordRecoveryController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'update'])->middleware('throttle:recovery-reset')->name('password.update');
    Route::get('/masuk', [SessionController::class, 'create'])->name('login');
    Route::post('/masuk', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/daftar', [RegistrationController::class, 'create'])->name('register');
    Route::post('/daftar', [RegistrationController::class, 'store'])
        ->middleware('throttle:registration')->name('register.store');
});

Route::post('/keluar', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'auth.active'])->group(function () {
    Route::get('/seller', [SellerProfileController::class, 'create'])->name('seller.profile.create');
    Route::post('/seller', [SellerProfileController::class, 'store'])->name('seller.profile.store');
});
