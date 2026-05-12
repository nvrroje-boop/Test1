<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\Semester;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesSsgData;
use Tests\TestCase;

class AcademicTimelineAttendanceScopeTest extends TestCase
{
    use CreatesSsgData;
    use RefreshDatabase;

    public function test_student_summary_counts_only_active_semester_events(): void
    {
        $department = $this->createDepartment('BSIT');
        $section = $this->createSection($department, 1, 'A');
        $admin = $this->createUserWithRole(User::ROLE_ADMIN, ['department_id' => $department->id]);
        $student = $this->createUserWithRole(User::ROLE_STUDENT, [
            'department_id' => $department->id,
            'section_id' => $section->id,
        ]);

        $oldSemester = Semester::query()->create([
            'name' => 'Old Semester',
            'start_date' => now()->subMonths(8)->toDateString(),
            'end_date' => now()->subMonths(3)->toDateString(),
            'is_active' => false,
        ]);
        $activeSemester = Semester::query()->create([
            'name' => 'Current Semester',
            'start_date' => now()->subDays(15)->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        $oldEvent = Event::query()->create([
            'event_title' => 'Old Required Event',
            'event_description' => 'Old semester required event.',
            'event_date' => now()->subMonths(4)->toDateString(),
            'event_time' => '09:00',
            'location' => 'Gym',
            'visibility' => 'public',
            'attendance_required' => true,
            'semester_id' => $oldSemester->id,
            'created_by_user_id' => $admin->id,
        ]);

        Event::query()->create([
            'event_title' => 'Current Required Event',
            'event_description' => 'Current semester required event.',
            'event_date' => now()->addDays(5)->toDateString(),
            'event_time' => '10:00',
            'location' => 'Auditorium',
            'visibility' => 'public',
            'attendance_required' => true,
            'semester_id' => $activeSemester->id,
            'created_by_user_id' => $admin->id,
        ]);

        EventAttendance::query()->create([
            'event_id' => $oldEvent->id,
            'user_id' => $student->id,
            'student_id' => $student->id,
            'token' => 'old-sem-attendance',
            'status' => 'present',
            'scanned_at' => now(),
        ]);

        $summary = app(AttendanceService::class)->getStudentSemesterSummary($student);

        $this->assertSame('Current Semester', $summary['label']);
        $this->assertSame(1, $summary['required_events']);
        $this->assertSame(0, $summary['present_count']);
        $this->assertSame(1, $summary['absence_count']);
    }
}
