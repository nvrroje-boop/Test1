<?php

namespace App\Services;

use App\Models\Event;
use App\Models\NotificationRule;
use App\Models\User;
use Illuminate\Support\Carbon;

class NotificationRuleEngineService
{
    public function __construct(
        private readonly SystemNotificationService $notificationService,
        private readonly AttendanceService $attendanceService,
        private readonly AcademicTimelineService $timelineService,
    ) {
    }

    public function processEventReminders(): int
    {
        $rule = NotificationRule::query()
            ->where('code', 'event_reminder_24h')
            ->where('is_active', true)
            ->first();

        if ($rule === null) {
            return 0;
        }

        $hours = (int) ($rule->conditions['hours_before'] ?? 24);
        $from = now()->addHours($hours)->subMinutes(30);
        $to = now()->addHours($hours)->addMinutes(30);

        $events = Event::query()
            ->whereBetween('event_date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $count = 0;
        foreach ($events as $event) {
            $students = User::query()
                ->whereHas('role', fn ($roleQuery) => $roleQuery->where('role_name', User::ROLE_STUDENT))
                ->when($event->visibility === 'private' && $event->department_id !== null, fn ($query) => $query->where('department_id', $event->department_id))
                ->get();

            $dateLabel = optional($event->event_date)?->format('M d, Y') ?? (string) $event->event_date;
            $timeLabel = substr((string) $event->event_time, 0, 5);
            $message = str_replace(
                ['{{event_title}}', '{{event_date}}', '{{event_time}}'],
                [$event->event_title, $dateLabel, $timeLabel],
                $rule->message_template,
            );

            $this->notificationService->createForUsers(
                $students,
                $rule->title_template,
                $message,
                'event',
                route('student.events.show', $event->id),
                $event,
            );
            $count += $students->count();
        }

        return $count;
    }

    public function triggerAbsenceThresholdForStudent(User $student): void
    {
        $rule = NotificationRule::query()
            ->where('code', 'absence_threshold_alert')
            ->where('is_active', true)
            ->first();
        if ($rule === null) {
            return;
        }

        $summary = $this->attendanceService->getStudentSemesterSummary($student);
        $absences = (int) ($summary['absence_count'] ?? 0);
        $threshold = (int) ($rule->conditions['min_absences'] ?? 3);
        if ($absences < $threshold) {
            return;
        }

        $message = str_replace(
            ['{{student_name}}', '{{absence_count}}'],
            [$student->name, (string) $absences],
            $rule->message_template,
        );

        $this->notificationService->broadcastToRole(
            $rule->target_role ?? 'admin',
            $rule->title_template,
            $message,
            'system',
            route('admin.reports.index'),
            null,
            $student->id,
        );
    }
}

