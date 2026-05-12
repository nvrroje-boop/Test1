<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\User;
use Illuminate\Support\Collection;

class AnalyticsIntelligenceService
{
    public function semesterAttendanceTrend(int $months = 6): array
    {
        $rows = EventAttendance::query()
            ->selectRaw("DATE_FORMAT(COALESCE(last_scanned_at, created_at), '%Y-%m') as month_key")
            ->selectRaw('COUNT(*) as total')
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->limit($months)
            ->get();

        return [
            'labels' => $rows->pluck('month_key')->all(),
            'values' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    public function departmentComparison(): array
    {
        return EventAttendance::query()
            ->join('users', 'event_attendances.user_id', '=', 'users.id')
            ->join('departments', 'users.department_id', '=', 'departments.id')
            ->selectRaw('departments.department_name as department')
            ->selectRaw("SUM(CASE WHEN event_attendances.status IN ('present','late') THEN 1 ELSE 0 END) as attended")
            ->groupBy('departments.department_name')
            ->orderByDesc('attended')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'department' => $row->department,
                'attended' => (int) $row->attended,
            ])
            ->all();
    }

    public function absenteeRiskStudents(int $threshold = 3): array
    {
        return User::query()
            ->whereHas('role', fn ($q) => $q->where('role_name', User::ROLE_STUDENT))
            ->withCount([
                'eventAttendances as absence_count' => fn ($q) => $q->where('status', 'absent'),
                'eventAttendances as present_count' => fn ($q) => $q->whereIn('status', ['present', 'late']),
            ])
            ->having('absence_count', '>=', $threshold)
            ->orderByDesc('absence_count')
            ->limit(20)
            ->get()
            ->map(function (User $student): array {
                $engagementScore = max(0, 100 - ((int) $student->absence_count * 12) + ((int) $student->present_count * 3));

                return [
                    'name' => $student->name,
                    'student_number' => $student->student_number,
                    'absence_count' => (int) $student->absence_count,
                    'present_count' => (int) $student->present_count,
                    'engagement_score' => min(100, $engagementScore),
                ];
            })
            ->all();
    }

    public function eventEffectiveness(): array
    {
        $events = Event::query()
            ->withCount([
                'attendances as attended_count' => fn ($q) => $q->whereIn('status', ['present', 'late']),
            ])
            ->orderByDesc('event_date')
            ->limit(20)
            ->get();

        return $events->map(function (Event $event): array {
            $eligibleCount = User::query()
                ->whereHas('role', fn ($q) => $q->where('role_name', User::ROLE_STUDENT))
                ->when($event->visibility === 'private' && $event->department_id !== null, fn ($q) => $q->where('department_id', $event->department_id))
                ->count();

            $rate = $eligibleCount > 0 ? round((((int) $event->attended_count) / $eligibleCount) * 100, 1) : 0;

            return [
                'event' => $event->event_title,
                'eligible' => $eligibleCount,
                'attended' => (int) $event->attended_count,
                'effectiveness_score' => $rate,
            ];
        })->all();
    }
}

