<?php

use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SellerProfileController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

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
