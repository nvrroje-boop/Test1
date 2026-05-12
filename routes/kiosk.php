<?php

use App\Http\Controllers\Kiosk\KioskLoginController;
use App\Http\Controllers\Kiosk\KioskController;
use Illuminate\Support\Facades\Route;

Route::prefix('kiosk')
    ->name('kiosk.')
    ->group(function (): void {
        // Kiosk entry routes
        Route::get('/login', [KioskLoginController::class, 'show'])->name('login');
        Route::post('/login', [KioskLoginController::class, 'authenticate'])->name('login.submit');
        Route::post('/authenticate', [KioskLoginController::class, 'authenticate'])->name('authenticate');

        // Authenticated kiosk routes (admin/officer only) with unauthorized access detection
        Route::middleware(['auth', 'password.changed', 'role:admin,officer', 'detect-kiosk-access'])->group(function (): void {
            Route::get('/landing', [KioskController::class, 'landing'])->name('landing');
            Route::match(['GET', 'POST'], '/logout', [KioskLoginController::class, 'logout'])->name('logout');
            
            // Attendance Control
            Route::match(['GET', 'POST'], '/attendance/{event}/start', [KioskController::class, 'startAttendance'])->name('attendance.start');
            Route::match(['GET', 'POST'], '/attendance/{event}/stop', [KioskController::class, 'stopAttendance'])->name('attendance.stop');
        });
    });
