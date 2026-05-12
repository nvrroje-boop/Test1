<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AcademicTimelineController;
use App\Http\Controllers\Admin\EventAttendanceController as EventAttendanceActionsController;
use App\Http\Controllers\Admin\AttendanceAnalyticsController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\ConcernController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\PasswordResetRequestController;
use App\Http\Controllers\Admin\PenaltyComplianceController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\SystemIntelligenceController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Student\DashboardController as ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'password.changed', 'role:admin', 'activity.log'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'profile'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/regenerate-qr', [ProfileController::class, 'regenerateQr'])->name('profile.regenerate-qr');
        Route::post('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');

        Route::controller(StudentController::class)
            ->prefix('students')
            ->name('students.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::get('/search', 'search')->name('search');
                Route::post('/', 'store')->middleware('permission:manage_students')->name('store');
                Route::post('/import/analyze', 'analyzeImport')->middleware('permission:manage_students')->name('import.analyze');
                Route::post('/import/process', 'processImport')->middleware('permission:manage_students')->name('import.process');
                Route::post('/{student}/resend-credentials', 'resendCredentials')->middleware('permission:manage_students')->name('resend-credentials');
                Route::post('/{student}/regenerate-qr', 'regenerateQr')->middleware('permission:manage_students')->name('regenerate-qr');
                Route::get('/{student}', 'show')->name('show');
                Route::get('/{student}/edit', 'edit')->name('edit');
                Route::put('/{student}', 'update')->middleware('permission:manage_students')->name('update');
                Route::delete('/{student}', 'destroy')->middleware('permission:manage_students')->name('destroy');
            });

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
            Route::get('/analytics/attendance', [AttendanceAnalyticsController::class, 'index'])->name('attendance.analytics');
            Route::get('/analytics/attendance/{event}', [AttendanceAnalyticsController::class, 'event'])->name('attendance.event');
            Route::get('/analytics/attendance/{event}/export', [AttendanceAnalyticsController::class, 'exportEvent'])->name('attendance.export-event');
            Route::get('/analytics/attendance/{event}/print', [AttendanceAnalyticsController::class, 'printEvent'])->name('attendance.print-event');
        });
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->middleware('permission:manage_reports')->name('reports.export.csv');
        Route::get('/reports/export/xlsx', [ReportController::class, 'exportXlsx'])->middleware('permission:manage_reports')->name('reports.export.xlsx');
        Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->middleware('permission:manage_reports')->name('reports.export.pdf');
        Route::post('/reports/penalty-compliance/{penaltyCompliance}/review', [PenaltyComplianceController::class, 'review'])
            ->middleware('permission:review_penalty_compliance')
            ->name('reports.penalty-compliance.review');
        Route::controller(AcademicTimelineController::class)
            ->prefix('academic-timeline')
            ->name('academic-timeline.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/semesters', 'storeSemester')->middleware('permission:manage_academic_timeline')->name('semesters.store');
                Route::post('/semesters/{semester}/activate', 'setActiveSemester')->middleware('permission:manage_academic_timeline')->name('semesters.activate');
                Route::post('/clearance-periods', 'storeClearancePeriod')->middleware('permission:manage_academic_timeline')->name('clearance-periods.store');
                Route::delete('/clearance-periods/{clearancePeriod}', 'destroyClearancePeriod')->middleware('permission:manage_academic_timeline')->name('clearance-periods.destroy');
                Route::post('/penalty-rules', 'storePenaltyRule')->middleware('permission:manage_academic_timeline')->name('penalty-rules.store');
                Route::delete('/penalty-rules/{penaltyRule}', 'destroyPenaltyRule')->middleware('permission:manage_academic_timeline')->name('penalty-rules.destroy');
            });

        Route::controller(ConcernController::class)
            ->prefix('concerns')
            ->name('concerns.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{concern}', 'show')->name('show');
                Route::put('/{concern}', 'update')->middleware('permission:manage_concerns')->name('update');
            });

        Route::controller(PasswordResetRequestController::class)
            ->prefix('password-reset-requests')
            ->name('password-reset-requests.')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/{passwordResetRequest}/approve', 'approve')->middleware('permission:manage_password_reset_requests')->name('approve');
                Route::post('/{passwordResetRequest}/reject', 'reject')->middleware('permission:manage_password_reset_requests')->name('reject');
            });

        Route::controller(RolePermissionController::class)
            ->prefix('security/role-permissions')
            ->name('security.role-permissions.')
            ->middleware('permission:manage_role_permissions')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'update')->name('update');
            });

        Route::get('/intelligence', [SystemIntelligenceController::class, 'index'])
            ->middleware('permission:manage_reports')
            ->name('intelligence.index');

        Route::controller(SystemSettingController::class)
            ->prefix('settings')
            ->name('settings.')
            ->middleware('permission:manage_academic_timeline')
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'update')->name('update');
            });
    });
