<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\User;
use App\Services\AcademicTimelineService;
use App\Services\QrCodeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EventController extends Controller
{
    public function index(Request $request, AcademicTimelineService $timelineService): View
    {
        /** @var User $student */
        $student = Auth::user();
        $activeSemester = $timelineService->getActiveSemester();
        $search = trim($request->string('q')->toString());
        $required = $request->string('required')->toString();
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString() ?: 'upcoming';

        $attendedEventIds = EventAttendance::query()
            ->where('user_id', $student->id)
            ->whereIn('status', ['present', 'late'])
            ->pluck('event_id')
            ->all();

        $query = Event::query()
            ->visibleToUser($student)
            ->when($activeSemester !== null, fn (Builder $builder) => $builder->where('semester_id', $activeSemester->id))
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('event_title', 'like', '%'.$search.'%')
                        ->orWhere('event_description', 'like', '%'.$search.'%')
                        ->orWhere('location', 'like', '%'.$search.'%');
                });
            })
            ->when($required !== '' && in_array($required, ['yes', 'no'], true), fn (Builder $builder) => $builder->where('attendance_required', $required === 'yes'))
            ->when($status === 'upcoming', fn (Builder $builder) => $builder->whereDate('event_date', '>=', today()))
            ->when($status === 'completed', fn (Builder $builder) => $builder->whereDate('event_date', '<', today()));

        if ($sort === 'oldest') {
            $query->orderBy('event_date')->orderBy('event_time');
        } elseif ($sort === 'latest') {
            $query->orderByDesc('event_date')->orderByDesc('event_time');
        } else {
            $query->orderBy('event_date')->orderBy('event_time');
        }

        $events = $query
            ->paginate(10)
            ->withQueryString()
            ->through(function (Event $event) use ($attendedEventIds): array {
                return [
                    'id' => $event->id,
                    'event_title' => $event->event_title,
                    'location' => $event->location,
                    'event_date' => optional($event->event_date)?->format('Y-m-d') ?? $event->event_date,
                    'event_time' => substr((string) $event->event_time, 0, 5),
                    'attendance_required' => (bool) $event->attendance_required,
                    'has_attended' => in_array($event->id, $attendedEventIds, true),
                ];
            });

        return view('student.events.index', [
            'events' => $events,
            'activeSemester' => $activeSemester,
            'filters' => [
                'q' => $search,
                'required' => $required,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(int $event, QrCodeService $qrCodeService, AcademicTimelineService $timelineService): View
    {
        /** @var User $student */
        $student = Auth::user();
        $student = $qrCodeService->ensureStudentIdentityToken($student);
        $activeSemester = $timelineService->getActiveSemester();

        $record = Event::query()->visibleToUser($student);
        if ($activeSemester !== null) {
            $record->where('semester_id', $activeSemester->id);
        }
        $record = $record->findOrFail($event);

        $attendanceRecord = EventAttendance::query()
            ->where('event_id', $record->id)
            ->where('user_id', $student->id)
            ->first();

        return view('student.events.show', [
            'event' => $record,
            'has_attended' => $attendanceRecord !== null && $attendanceRecord->time_out !== null,
            'attendanceRecord' => $attendanceRecord,
            'studentQrImage' => $qrCodeService->getQrImageForStudent($record, $student),
            'attendanceTokenExpiresAt' => $record->attendance_token_expires_at,
        ]);
    }

    public function attend(int $event): RedirectResponse
    {
        $eventRecord = Event::query()->findOrFail($event);

        return redirect()
            ->route('student.events.show', $eventRecord)
            ->with('info', 'Present your student QR at the attendance kiosk, or self-scan the event QR if it is available on site.');
    }
}
