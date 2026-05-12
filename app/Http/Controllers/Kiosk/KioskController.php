<?php

namespace App\Http\Controllers\Kiosk;

use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use App\Models\Event;
use App\Services\SystemNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class KioskController extends Controller
{
    /**
     * Show the kiosk landing/dashboard page.
     */
    public function landing(AttendanceService $attendanceService): View
    {
        $user = Auth::user();
        $user->loadMissing('role');

        $portalLabel = $user->isAdmin() ? 'Admin' : 'Officer';
        $summary = $attendanceService->getSummary();

        $summaryCards = [
            [
                'label' => "Today's scans",
                'value' => $summary['today_scans'] ?? 0,
                'caption' => 'QR validations recorded today.',
                'tone' => 'green',
                'icon' => 'M9 16.17 5.12 12.29 3.7 13.7 9 19l12-12-1.41-1.41L9 16.17ZM5 5h4v4H5V5Zm10 0h4v4h-4V5ZM5 15h4v4H5v-4Z',
            ],
            [
                'label' => 'Active events',
                'value' => $summary['active_events'] ?? 0,
                'caption' => 'Sessions currently ready for attendance.',
                'tone' => 'info',
                'icon' => 'M7 2h2v2h6V2h2v2h3a2 2 0 0 1 2 2v12a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V6a2 2 0 0 1 2-2h3V2Zm13 8H4v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8Z',
            ],
            [
                'label' => 'Attendance rate',
                'value' => $summary['attendance_rate'] ?? '0%',
                'caption' => 'Participation completion across tracked attendance.',
                'tone' => 'amber',
                'icon' => 'M5 9.2h3V19H5V9.2Zm5.5-4.2h3V19h-3V5Zm5.5 7h3V19h-3v-7Z',
            ],
        ];

        return view('kiosk.landing', [
            'summary' => $summary,
            'recentAttendance' => $attendanceService->getRecentAttendance(),
            'sessions' => $attendanceService->getSessions(),
            'summaryCards' => $summaryCards,
            'portalLabel' => $portalLabel,
        ]);
    }

    /**
     * Start attendance for a specific event.
     */
    public function startAttendance(Event $event, SystemNotificationService $notificationService): RedirectResponse
    {
        $event->update([
            'attendance_active' => true,
            'attendance_started_at' => now(),
            'attendance_started_by_user_id' => Auth::id(),
        ]);

        // Notify students
        $notificationService->broadcastToRole(
            'student',
            'Time-In Started',
            'Attendance is now open for: ' . $event->event_title . '. Please present your QR code at the kiosk.',
            'event',
            route('student.dashboard'),
            null,
            $event->id
        );

        return redirect()
            ->route('kiosk.landing')
            ->with('success', 'Attendance started for ' . $event->event_title . '. Students have been notified.');
    }

    /**
     * Stop attendance for a specific event.
     */
    public function stopAttendance(Event $event): RedirectResponse
    {
        $event->update([
            'attendance_active' => false,
            'attendance_stopped_at' => now(),
        ]);

        return redirect()
            ->route('kiosk.landing')
            ->with('success', 'Attendance stopped for ' . $event->event_title . '.');
    }
}
