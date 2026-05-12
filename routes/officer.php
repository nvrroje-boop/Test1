<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\EventAttendanceController as EventAttendanceActionsController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\ConcernController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Student\DashboardController as ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('officer')
    ->name('officer.')
    ->middleware(['auth', 'password.changed', 'role:officer', 'activity.log'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'profile'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/regenerate-qr', [ProfileController::class, 'regenerateQr'])->name('profile.regenerate-qr');
        Route::post('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');

        Route::controller(AnnouncementController::class)
            ->prefix('announcements')
            ->name('announcements.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->middleware('permission:manage_announcements')->name('store');
                Route::get('/{announcement}', 'show')->name('show');
                Route::get('/{announcement}/edit', 'edit')->name('edit');
                Route::put('/{announcement}', 'update')->middleware('permission:manage_announcements')->name('update');
                Route::delete('/{announcement}', 'destroy')->middleware('permission:manage_announcements')->name('destroy');
                Route::post('/{announcement}/archive', 'archive')->middleware('permission:manage_announcements')->name('archive');
                Route::post('/{announcement}/unarchive', 'unarchive')->middleware('permission:manage_announcements')->name('unarchive');
                Route::post('/{announcement}/send', 'send')->middleware('permission:manage_announcements')->name('send');
                Route::post('/{announcement}/resend-failed', 'resendFailed')->middleware('permission:manage_announcements')->name('resend-failed');
                Route::post('/target-preview', 'getTargetPreview')->middleware('permission:manage_announcements')->name('target-preview');
            });

        Route::controller(EventController::class)
            ->prefix('events')
            ->name('events.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->middleware('permission:manage_events')->name('store');
                Route::get('/{event}', 'show')->name('show');
                Route::get('/{event}/edit', 'edit')->name('edit');
                Route::put('/{event}', 'update')->middleware('permission:manage_events')->name('update');
                Route::post('/{event}/resend-qr-emails', 'resendQrEmails')->middleware('permission:manage_events')->name('resend-qr-emails');
                Route::delete('/{event}', 'destroy')->middleware('permission:manage_events')->name('destroy');
                Route::post('/{event}/attendance/start', [EventAttendanceActionsController::class, 'start'])->middleware('permission:manage_attendance')->name('attendance.start');
                Route::match(['GET', 'POST'], '/{event}/attendance/stop', [EventAttendanceActionsController::class, 'stop'])->middleware('permission:manage_attendance')->name('attendance.stop');
                Route::post('/{event}/attendance/extend', [EventAttendanceActionsController::class, 'extend'])->middleware('permission:manage_attendance')->name('attendance.extend');
                Route::post('/{event}/attendance/scan', [EventAttendanceActionsController::class, 'scan'])->middleware('permission:manage_attendance')->name('attendance.scan');
                Route::post('/{event}/attendance/manual', [EventAttendanceActionsController::class, 'upsert'])->middleware('permission:manage_attendance')->name('attendance.manual');
            });

        Route::middleware('detect-kiosk-access')->group(function (): void {
            Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        });
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->middleware('permission:manage_reports')->name('reports.export.csv');
        Route::get('/reports/export/xlsx', [ReportController::class, 'exportXlsx'])->middleware('permission:manage_reports')->name('reports.export.xlsx');
        Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->middleware('permission:manage_reports')->name('reports.export.pdf');

        Route::controller(ConcernController::class)
            ->prefix('concerns')
            ->name('concerns.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{concern}', 'show')->name('show');
                Route::put('/{concern}', 'update')->middleware('permission:manage_concerns')->name('update');
            });
    });
