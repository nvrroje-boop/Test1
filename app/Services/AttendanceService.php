<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\Semester;
use App\Models\User;
use App\Support\PublicContentQuality;
use Carbon\CarbonImmutable;

class AttendanceService
{
    public function __construct(
        private readonly AcademicTimelineService $timelineService,
        private readonly PenaltyRuleService $penaltyRuleService,
    ) {
    }

    public function getSummary(): array
    {
        $todayScans = EventAttendance::query()
            ->whereDate('last_scanned_at', today())
            ->count();

        $activeEvents = Event::query()
            ->whereDate('event_date', '>=', today())
            ->count();

        $studentCount = User::query()
            ->whereHas('role', fn ($roleQuery) => $roleQuery->where('role_name', User::ROLE_STUDENT))
            ->count();

        $semester = $this->timelineService->getActiveSemester();
        $requiredEventCount = $this->requiredEventsQuery($semester)->count();

        $requiredAttendanceCount = EventAttendance::query()
            ->whereHas('event', function ($eventQuery) use ($semester): void {
                $eventQuery->where('attendance_required', true);
                $this->applySemesterFilterToEvents($eventQuery, $semester);
            })
            ->whereIn('status', ['present', 'late'])
            ->count();

        $attendanceRate = $this->formatRate(
            $requiredAttendanceCount,
            $studentCount * $requiredEventCount,
        );

        return [
            'today_scans' => $todayScans,
            'active_events' => $activeEvents,
            'attendance_rate' => $attendanceRate,
        ];
    }

    public function getRecentAttendance(int $limit = 5): array
    {
        return EventAttendance::query()
            ->with(['student', 'event'])
            ->orderByDesc('last_scanned_at')
            ->limit($limit)
            ->get()
            ->map(function (EventAttendance $attendance): array {
                return [
                    'student' => $attendance->student?->name ?? 'Unknown student',
                    'event' => $attendance->event?->event_title ?? 'Unknown event',
                    'time' => optional($attendance->last_scanned_at ?? $attendance->time_in)?->format('M d, Y h:i A') ?? 'Not scanned',
                    'status' => ucfirst($attendance->status ?? 'present'),
                ];
            })
            ->all();
    }

    public function getSessions(int $limit = 5): array
    {
        return Event::query()
            ->orderByDesc('event_date')
            ->orderByDesc('event_time')
            ->limit(max($limit * 3, 12))
            ->get()
            ->filter(fn (Event $event): bool => PublicContentQuality::isMeaningful($event->event_title, 2))
            ->take($limit)
            ->map(function (Event $event): array {
                return [
                    'id' => $event->id,
                    'event' => $event->event_title,
                    'window' => trim(
                        (optional($event->event_date)?->format('M d, Y') ?? (string) $event->event_date)
                        .' '
                        .substr((string) $event->event_time, 0, 5)
                    ),
                    'status' => $this->sessionStatus($event),
                    'attendance_active' => (bool) $event->attendance_active,
                ];
            })
            ->all();
    }

    public function getStudentAttendanceRate(User $student): string
    {
        $summary = $this->getStudentSemesterSummary($student);

        return $summary['attendance_rate'];
    }

    public function getStudentSemesterSummary(User $student, ?CarbonImmutable $referenceDate = null): array
    {
        $context = $this->semesterContext($referenceDate);
        $semester = $context['semester'];

        $requiredEvents = Event::query()
            ->visibleToUser($student)
            ->where('attendance_required', true);
        $this->applySemesterFilterToEvents($requiredEvents, $semester, $context);
        $requiredEventCount = $requiredEvents->count();

        $presentCount = EventAttendance::query()
            ->where('user_id', $student->id)
            ->whereIn('status', ['present', 'late'])
            ->whereHas('event', function ($eventQuery) use ($student, $semester, $context): void {
                $eventQuery
                    ->visibleToUser($student)
                    ->where('attendance_required', true);
                $this->applySemesterFilterToEvents($eventQuery, $semester, $context);
            })
            ->count();

        $absenceCount = max($requiredEventCount - $presentCount, 0);
        $penalty = $this->penaltyRuleService->resolveForAbsences($absenceCount, $semester);

        return [
            'label' => $context['label'],
            'required_events' => $requiredEventCount,
            'present_count' => $presentCount,
            'absence_count' => $absenceCount,
            'attendance_rate' => $this->formatRate($presentCount, $requiredEventCount),
            'range' => $context['range'],
            'semester_id' => $semester?->id,
            'clearance_mode' => $this->timelineService->isClearanceMode($semester),
            'penalty' => $this->penaltyPayload($penalty),
        ];
    }

    public function getSemesterClearanceSummary(?CarbonImmutable $referenceDate = null): array
    {
        $context = $this->semesterContext($referenceDate);
        $semester = $context['semester'];

        $students = User::query()
            ->whereHas('role', fn ($roleQuery) => $roleQuery->where('role_name', User::ROLE_STUDENT))
            ->with(['department', 'section'])
            ->orderBy('name')
            ->get();

        $requiredEvents = Event::query()
            ->where('attendance_required', true);
        $this->applySemesterFilterToEvents($requiredEvents, $semester, $context);
        $requiredEvents = $requiredEvents->get(['id', 'department_id', 'visibility']);

        $attendanceRows = EventAttendance::query()
            ->whereHas('event', function ($eventQuery) use ($semester, $context): void {
                $eventQuery->where('attendance_required', true);
                $this->applySemesterFilterToEvents($eventQuery, $semester, $context);
            })
            ->whereIn('status', ['present', 'late'])
            ->get(['user_id', 'event_id']);

        $attendanceByStudent = $attendanceRows
            ->groupBy('user_id')
            ->map(fn ($group) => $group->pluck('event_id')->unique()->values());

        $rows = $students->map(function (User $student) use ($requiredEvents, $attendanceByStudent, $semester): array {
            $eligibleEventIds = $requiredEvents
                ->filter(function (Event $event) use ($student): bool {
                    if ($event->visibility === 'public') {
                        return true;
                    }

                    return $student->department_id !== null && $event->department_id === $student->department_id;
                })
                ->pluck('id');

            $requiredCount = $eligibleEventIds->count();
            $presentCount = $attendanceByStudent
                ->get($student->id, collect())
                ->intersect($eligibleEventIds)
                ->count();
            $absenceCount = max($requiredCount - $presentCount, 0);
            $penalty = $this->penaltyRuleService->resolveForAbsences($absenceCount, $semester);

            return [
                'student_id' => $student->id,
                'semester_id' => $semester?->id,
                'name' => $student->name,
                'student_number' => $student->student_number ?: 'N/A',
                'department' => $student->department?->department_name ?: 'N/A',
                'section' => $student->section?->section_name ?: 'N/A',
                'required_events' => $requiredCount,
                'present_count' => $presentCount,
                'absence_count' => $absenceCount,
                'attendance_rate' => $this->formatRate($presentCount, $requiredCount),
                'penalty' => $this->penaltyPayload($penalty),
            ];
        })->all();

        return [
            'label' => $context['label'],
            'range' => $context['range'],
            'semester_id' => $semester?->id,
            'clearance_mode' => $this->timelineService->isClearanceMode($semester),
            'student_count' => count($rows),
            'required_event_count' => $requiredEvents->count(),
            'total_present_count' => array_sum(array_column($rows, 'present_count')),
            'total_absence_count' => array_sum(array_column($rows, 'absence_count')),
            'students_with_absences' => count(array_filter($rows, fn (array $row): bool => $row['absence_count'] > 0)),
            'rows' => $rows,
        ];
    }

    private function requiredEventsQuery(?Semester $semester)
    {
        $query = Event::query()->where('attendance_required', true);
        $this->applySemesterFilterToEvents($query, $semester);

        return $query;
    }

    private function applySemesterFilterToEvents($query, ?Semester $semester, ?array $context = null): void
    {
        if ($semester !== null) {
            $query->where('semester_id', $semester->id);

            return;
        }

        $fallbackContext = $context ?? $this->semesterContext();
        $query->whereBetween('event_date', [
            $fallbackContext['start']->toDateString(),
            $fallbackContext['end']->toDateString(),
        ]);
    }

    private function semesterContext(?CarbonImmutable $referenceDate = null): array
    {
        $reference = $referenceDate ?? CarbonImmutable::now();
        $semester = $this->timelineService->getActiveSemester($reference);

        if ($semester !== null) {
            return [
                'semester' => $semester,
                'label' => $semester->name,
                'start' => CarbonImmutable::parse($semester->start_date->toDateString()),
                'end' => CarbonImmutable::parse($semester->end_date->toDateString()),
                'range' => $semester->start_date->format('M d, Y').' - '.$semester->end_date->format('M d, Y'),
            ];
        }

        return $this->legacySemesterWindow($reference);
    }

    private function legacySemesterWindow(CarbonImmutable $reference): array
    {
        if ($reference->month >= 7) {
            $start = CarbonImmutable::create($reference->year, 7, 1, 0, 0, 0, $reference->timezone);
            $end = CarbonImmutable::create($reference->year, 12, 31, 23, 59, 59, $reference->timezone);

            return [
                'semester' => null,
                'start' => $start,
                'end' => $end,
                'label' => 'First Semester',
                'range' => $start->format('M d, Y').' - '.$end->format('M d, Y'),
            ];
        }

        $start = CarbonImmutable::create($reference->year, 1, 1, 0, 0, 0, $reference->timezone);
        $end = CarbonImmutable::create($reference->year, 6, 30, 23, 59, 59, $reference->timezone);

        return [
            'semester' => null,
            'start' => $start,
            'end' => $end,
            'label' => 'Second Semester',
            'range' => $start->format('M d, Y').' - '.$end->format('M d, Y'),
        ];
    }

    private function penaltyPayload(?\App\Models\PenaltyRule $penalty): array
    {
        return [
            'id' => $penalty?->id,
            'description' => $penalty?->penalty_description,
            'severity_level' => $penalty?->severity_level,
        ];
    }

    private function formatRate(int $completed, int $total): string
    {
        if ($total <= 0) {
            return 'N/A';
        }

        return (string) round(($completed / $total) * 100).'%';
    }

    private function sessionStatus(Event $event): string
    {
        $eventDate = optional($event->event_date)?->format('Y-m-d') ?? $event->event_date;
        $todayDate = today()->format('Y-m-d');

        if ($eventDate > $todayDate) {
            return 'Upcoming';
        }

        if ($eventDate < $todayDate) {
            return 'Completed';
        }

        return 'Live';
    }
}
