<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ForgotPasswordRequestController;
use Illuminate\Support\Facades\Route;

Route::controller(LoginController::class)->group(function () {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store')->name('login.attempt');
    Route::post('/logout', 'destroy')->name('logout');
});

Route::controller(ForgotPasswordRequestController::class)->group(function () {
    Route::get('/forgot-password', 'create')->name('forgot-password');
    Route::post('/forgot-password', 'store')->name('forgot-password.store');
});
