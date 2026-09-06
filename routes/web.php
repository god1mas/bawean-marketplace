<?php

use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [SessionController::class, 'create'])->name('login');
    Route::post('/masuk', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/daftar', [RegistrationController::class, 'create'])->name('register');
    Route::post('/daftar', [RegistrationController::class, 'store'])
        ->middleware('throttle:registration')->name('register.store');
});

Route::post('/keluar', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
