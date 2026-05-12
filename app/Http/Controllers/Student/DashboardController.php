<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Concern;
use App\Models\ClearanceEvaluation;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AcademicTimelineService;
use App\Services\AttendanceService;
use App\Services\PenaltyComplianceService;
use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        AttendanceService $attendanceService,
        AcademicTimelineService $timelineService
    ): View
    {
        /** @var User $student */
        $student = Auth::user();
        $activeSemester = $timelineService->getActiveSemester();
        $search = trim($request->string('q')->toString());

        $upcomingEventModels = Event::query()
            ->visibleToUser($student)
            ->when($activeSemester !== null, fn (Builder $query) => $query->where('semester_id', $activeSemester->id))
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->orderBy('event_time')
            ->limit(5)
            ->get();

        $attendedEventIds = EventAttendance::query()
            ->where('user_id', $student->id)
            ->whereIn('status', ['present', 'late'])
            ->pluck('event_id')
            ->all();

        $upcomingEvents = $upcomingEventModels
            ->map(function (Event $event) use ($attendedEventIds): array {
                return [
                    'id' => $event->id,
                    'title' => $event->event_title,
                    'schedule' => trim(
                        (optional($event->event_date)?->format('F d, Y') ?? (string) $event->event_date)
                        .' - '
                        .substr((string) $event->event_time, 0, 5)
                    ),
                    'requires_attendance' => (bool) $event->attendance_required,
                    'checked_in' => in_array($event->id, $attendedEventIds, true),
                ];
            })
            ->values();

        $announcements = Announcement::query()
            ->published()
            ->visibleToUser($student)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'status' => ucfirst($announcement->visibility),
                'created_at' => $announcement->created_at?->format('M d, Y'),
            ])
            ->values();

        $pendingConcernsCount = Concern::query()
            ->where('submitted_by_user_id', $student->id)
            ->where(function (Builder $query): void {
                $query
                    ->whereNull('reply_message')
                    ->orWhere('status', '!=', Concern::STATUS_RESOLVED);
            })
            ->count();

        $eventsNeedingCheckin = $upcomingEvents
            ->filter(fn (array $event): bool => $event['requires_attendance'] && ! $event['checked_in'])
            ->count();

        $profileMissingFields = collect([
            blank($student->phone) ? 'Phone number' : null,
            blank($student->course) ? 'Course' : null,
            $student->department_id === null ? 'Department' : null,
            $student->section_id === null ? 'Section' : null,
        ])->filter()->values()->all();

        $profileCompleteness = max(0, min(100, (int) round(((4 - count($profileMissingFields)) / 4) * 100)));
        $semesterSummary = $attendanceService->getStudentSemesterSummary($student);
        $clearanceEvaluation = null;
        if (($semesterSummary['semester_id'] ?? null) !== null) {
            $clearanceEvaluation = ClearanceEvaluation::query()
                ->where('user_id', $student->id)
                ->where('semester_id', $semesterSummary['semester_id'])
                ->first();
        }

        $nextEvent = $upcomingEventModels->first();
        $nextEventHoursLeft = null;
        if ($nextEvent !== null && $nextEvent->event_date !== null) {
            try {
                $eventAt = Carbon::parse(
                    $nextEvent->event_date->format('Y-m-d')
                    .' '
                    .substr((string) $nextEvent->event_time, 0, 5)
                );
                $nextEventHoursLeft = now()->diffInHours($eventAt, false);
            } catch (\Throwable $exception) {
                $nextEventHoursLeft = null;
            }
        }

        $smartActions = [
            [
                'title' => 'Continue Attendance Tracking',
                'text' => $eventsNeedingCheckin > 0
                    ? $eventsNeedingCheckin.' attendance-required event(s) are waiting for your check-in.'
                    : 'You are up to date with attendance-required events.',
                'href' => route('student.events.index'),
                'cta' => 'Open Events',
                'variant' => 'accent',
            ],
            [
                'title' => 'Review Concern Replies',
                'text' => $pendingConcernsCount > 0
                    ? 'You still have '.$pendingConcernsCount.' concern(s) awaiting a full response.'
                    : 'All submitted concerns have been addressed.',
                'href' => route('student.concerns.index'),
                'cta' => 'Open Concerns',
                'variant' => 'secondary',
            ],
            [
                'title' => 'Complete Profile Record',
                'text' => empty($profileMissingFields)
                    ? 'Your profile record is complete.'
                    : 'Missing: '.implode(', ', $profileMissingFields).'.',
                'href' => route('student.profile'),
                'cta' => 'Update Profile',
                'variant' => 'primary',
            ],
        ];

        $searchResults = collect();
        if ($search !== '') {
            $searchResults = collect();

            $announcementResults = Announcement::query()
                ->published()
                ->visibleToUser($student)
                ->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('title', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('message', 'like', '%'.$search.'%');
                })
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (Announcement $announcement): array => [
                    'type' => 'Announcement',
                    'title' => $announcement->title,
                    'meta' => $announcement->created_at?->format('M d, Y') ?? 'No date',
                    'link' => route('student.announcements.show', $announcement->id),
                ]);

            $eventResults = Event::query()
                ->visibleToUser($student)
                ->when($activeSemester !== null, fn (Builder $query) => $query->where('semester_id', $activeSemester->id))
                ->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('event_title', 'like', '%'.$search.'%')
                        ->orWhere('event_description', 'like', '%'.$search.'%')
                        ->orWhere('location', 'like', '%'.$search.'%');
                })
                ->orderByDesc('event_date')
                ->limit(5)
                ->get()
                ->map(fn (Event $event): array => [
                    'type' => 'Event',
                    'title' => $event->event_title,
                    'meta' => trim((optional($event->event_date)?->format('M d, Y') ?? '').' '.$event->location),
                    'link' => route('student.events.show', $event->id),
                ]);

            $concernResults = Concern::query()
                ->where('submitted_by_user_id', $student->id)
                ->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('title', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('reply_message', 'like', '%'.$search.'%');
                })
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (Concern $concern): array => [
                    'type' => 'Concern',
                    'title' => $concern->title,
                    'meta' => Str::limit((string) $concern->description, 80),
                    'link' => route('student.concerns.show', $concern->id),
                ]);

            $searchResults = $announcementResults
                ->concat($eventResults)
                ->concat($concernResults)
                ->take(12)
                ->values();
        }

        return view('student.dashboard.index', [
            'student' => [
                'name' => $student->name,
                'email' => $student->email,
            ],
            'attendanceRate' => $attendanceService->getStudentAttendanceRate($student),
            'announcements' => $announcements->take(3)->all(),
            'upcomingEvents' => $upcomingEvents->take(3)->all(),
            'pendingConcernsCount' => $pendingConcernsCount,
            'eventsNeedingCheckin' => $eventsNeedingCheckin,
            'profileCompleteness' => $profileCompleteness,
            'profileMissingFields' => $profileMissingFields,
            'semesterSummary' => $semesterSummary,
            'clearanceEvaluationStatus' => $clearanceEvaluation?->status ?? 'for_review',
            'activeSemester' => $activeSemester,
            'clearanceMode' => $timelineService->isClearanceMode($activeSemester),
            'unreadNotificationCount' => SystemNotification::query()
                ->visibleToUser($student)
                ->whereNull('read_at')
                ->count(),
            'smartActions' => $smartActions,
            'search' => $search,
            'searchResults' => $searchResults,
            'nextEventReminder' => $nextEvent !== null ? [
                'title' => $nextEvent->event_title,
                'schedule' => trim(
                    (optional($nextEvent->event_date)?->format('F d, Y') ?? (string) $nextEvent->event_date)
                    .' - '
                    .substr((string) $nextEvent->event_time, 0, 5)
                ),
                'hours_left' => $nextEventHoursLeft,
            ] : null,
        ]);
    }

    public function profile(AttendanceService $attendanceService, QrCodeService $qrCodeService): View
    {
        /** @var User $student */
        $student = Auth::user();
        $student = $qrCodeService->ensureStudentIdentityToken($student);

        return view('student.profile.index', [
            'student' => $student->load(['role', 'department', 'section']),
            'semesterSummary' => $attendanceService->getStudentSemesterSummary($student),
            'studentQrImage' => $qrCodeService->getStudentIdentityQrImage($student),
        ]);
    }

    public function regenerateQr(QrCodeService $qrCodeService): RedirectResponse
    {
        /** @var User $student */
        $student = Auth::user();
        $qrCodeService->regenerateStudentToken($student);

        return redirect()
            ->route($this->portalRouteName('profile', $student->isAdmin() ? 'admin' : ($student->isOfficer() ? 'officer' : 'student')))
            ->with('success', 'Your student QR pass has been regenerated. Old versions of this QR are now invalid.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . Auth::id(),
            'phone' => 'nullable|string|max:30',
            'course' => 'nullable|string|max:100',
            'profile_photo' => 'nullable|image|max:2048', // 2MB Max
        ]);

        /** @var User $student */
        $student = Auth::user();
        $data = $request->only(['name', 'email', 'phone', 'course']);

        if ($request->hasFile('profile_photo')) {
            // Delete old photo if exists
            if ($student->profile_photo_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($student->profile_photo_path);
            }
            $data['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $student->update($data);

        return redirect()
            ->route($this->portalRouteName('profile', $student->isAdmin() ? 'admin' : ($student->isOfficer() ? 'officer' : 'student')))
            ->with('success', 'Profile updated successfully.');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'confirmed'],
        ]);

        /** @var User $student */
        $student = Auth::user();
        $student->update([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        return redirect()
            ->route($this->portalRouteName('profile', $student->isAdmin() ? 'admin' : ($student->isOfficer() ? 'officer' : 'student')))
            ->with('success', 'Password changed successfully.');
    }

    public function attendanceHistory(
        Request $request,
        AttendanceService $attendanceService,
        PenaltyComplianceService $penaltyComplianceService
    ): View
    {
        /** @var User $student */
        $student = Auth::user();

        $search = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString() ?: 'latest';
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();

        $historyQuery = EventAttendance::query()
            ->with(['event'])
            ->where('user_id', $student->id)
            ->whereHas('event', fn (Builder $query) => $query->visibleToUser($student))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->whereHas('event', function (Builder $eventQuery) use ($search): void {
                    $eventQuery
                        ->where('event_title', 'like', '%'.$search.'%')
                        ->orWhere('location', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($status, ['present', 'late', 'absent'], true), fn (Builder $query) => $query->where('status', $status))
            ->when($from !== '', fn (Builder $query) => $query->whereDate('last_scanned_at', '>=', $from))
            ->when($to !== '', fn (Builder $query) => $query->whereDate('last_scanned_at', '<=', $to));

        if ($sort === 'oldest') {
            $historyQuery->orderBy('last_scanned_at');
        } elseif ($sort === 'event') {
            $historyQuery
                ->join('events', 'event_attendances.event_id', '=', 'events.id')
                ->orderBy('events.event_title')
                ->select('event_attendances.*');
        } else {
            $historyQuery->orderByDesc('last_scanned_at');
        }

        $history = $historyQuery
            ->paginate(12)
            ->withQueryString()
            ->through(function (EventAttendance $attendance): array {
                return [
                    'id' => $attendance->id,
                    'event_title' => $attendance->event?->event_title ?? 'Unknown Event',
                    'location' => $attendance->event?->location ?? 'N/A',
                    'event_date' => optional($attendance->event?->event_date)?->format('M d, Y') ?? 'N/A',
                    'time_in' => optional($attendance->time_in)->format('M d, Y h:i A'),
                    'time_out' => optional($attendance->time_out)->format('M d, Y h:i A'),
                    'last_scanned_at' => optional($attendance->last_scanned_at)->format('M d, Y h:i A'),
                    'status' => $attendance->status ?? 'present',
                    'method' => $attendance->attendance_method ?? 'kiosk',
                ];
            });

        $semesterSummary = $attendanceService->getStudentSemesterSummary($student);

        return view('student.attendance.index', [
            'history' => $history,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'sort' => $sort,
                'from' => $from,
                'to' => $to,
            ],
            'semesterSummary' => $semesterSummary,
            'penaltyWorkflow' => $penaltyComplianceService->getStudentWorkflow($student, $semesterSummary),
        ]);
    }
}
