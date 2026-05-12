<?php

namespace App\Http\Middleware;

use App\Models\KioskAccessLog;
use App\Models\User;
use App\Services\SystemNotificationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class DetectUnauthorizedKioskAccess
{
    private const ALERT_THRESHOLD = 3;

    /**
     * Handle kiosk access with role checks and abuse-threshold alerting.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = Auth::user();
        $isAdminKiosk = $request->routeIs('admin.attendance.*');
        $isOfficerKiosk = $request->routeIs('officer.attendance.*');
        $isKioskLanding = $request->routeIs('kiosk.landing');
        $isKioskLogout = $request->routeIs('kiosk.logout');
        $isKioskRoute = $isAdminKiosk || $isOfficerKiosk || $isKioskLanding;

        if (! $isKioskRoute || $isKioskLogout) {
            return $next($request);
        }

        if (! $user) {
            return $next($request);
        }

        $isAdmin = $user->isAdmin();
        $isOfficer = $user->isOfficer();
        $isStudent = $user->isStudentPortalUser();

        $isUnauthorized = ($isAdminKiosk && ! $isAdmin)
            || ($isOfficerKiosk && ! $isOfficer)
            || ($isKioskLanding && ! ($isAdmin || $isOfficer));

        if (! $isUnauthorized) {
            return $next($request);
        }

        $attemptLog = $this->logUnauthorizedAccess($request, $user);
        if ($attemptLog !== null) {
            $this->notifyAdminOnThreshold($attemptLog, $user);
        }

        if ($isStudent) {
            return redirect()
                ->route('student.dashboard')
                ->with('error', 'Unauthorized access to kiosk.');
        }

        return redirect()
            ->route('welcome')
            ->with('error', 'Unauthorized access to kiosk.');
    }

    private function logUnauthorizedAccess(Request $request, User $user): ?KioskAccessLog
    {
        if (! Schema::hasTable('kiosk_access_logs')) {
            Log::warning('kiosk_access_logs table is missing; skipping unauthorized kiosk access persistence.');

            return null;
        }

        $log = KioskAccessLog::query()
            ->where('user_id', $user->id)
            ->whereDate('created_at', today())
            ->first();

        if ($log !== null) {
            $log->increment('attempt_count');
            $log->forceFill([
                'ip_address' => $request->ip(),
                'last_attempt_at' => now(),
            ])->save();
        } else {
            $log = KioskAccessLog::query()->create([
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'attempt_count' => 1,
                'last_attempt_at' => now(),
            ]);
        }

        Log::warning('Unauthorized kiosk access attempt', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role?->display_name ?? $user->role?->role_name ?? 'Unknown',
            'attempt_count' => $log->attempt_count,
            'ip_address' => $request->ip(),
            'url' => $request->fullUrl(),
        ]);

        return $log->fresh();
    }

    private function notifyAdminOnThreshold(KioskAccessLog $attemptLog, User $attemptingUser): void
    {
        if ((int) $attemptLog->attempt_count !== self::ALERT_THRESHOLD) {
            return;
        }

        app(SystemNotificationService::class)->broadcastToRole(
            'admin',
            'Kiosk Security Alert',
            $attemptingUser->name.' attempted kiosk access multiple times today.',
            'security',
            route('admin.dashboard'),
            null,
            $attemptingUser->id,
        );
    }
}
