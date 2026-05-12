<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\PenaltyRule;
use App\Models\Semester;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesSsgData;
use Tests\TestCase;

class PenaltyRuleMatchingTest extends TestCase
{
    use CreatesSsgData;
    use RefreshDatabase;

    public function test_penalty_rule_is_applied_from_absence_count(): void
    {
        $department = $this->createDepartment('BSIT');
        $section = $this->createSection($department, 1, 'A');
        $admin = $this->createUserWithRole(User::ROLE_ADMIN, ['department_id' => $department->id]);
        $student = $this->createUserWithRole(User::ROLE_STUDENT, [
            'department_id' => $department->id,
            'section_id' => $section->id,
        ]);

        $semester = Semester::query()->create([
            'name' => '1st Semester',
            'start_date' => now()->subDays(30)->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        PenaltyRule::query()->create([
            'semester_id' => $semester->id,
            'min_absences' => 2,
            'max_absences' => 2,
            'severity_level' => 'moderate',
            'penalty_description' => '2 canned goods',
            'is_active' => true,
        ]);

        $events = collect([
            ['title' => 'Event A', 'date' => now()->toDateString()],
            ['title' => 'Event B', 'date' => now()->addDays(3)->toDateString()],
            ['title' => 'Event C', 'date' => now()->addDays(6)->toDateString()],
        ])->map(fn (array $payload) => Event::query()->create([
            'event_title' => $payload['title'],
            'event_description' => $payload['title'].' description for testing.',
            'event_date' => $payload['date'],
            'event_time' => '09:00',
            'location' => 'Gym',
            'visibility' => 'public',
            'attendance_required' => true,
            'semester_id' => $semester->id,
            'created_by_user_id' => $admin->id,
        ]));

        EventAttendance::query()->create([
            'event_id' => $events->first()->id,
            'user_id' => $student->id,
            'student_id' => $student->id,
            'token' => 'penalty-matching-token',
            'status' => 'present',
            'scanned_at' => now(),
        ]);

        $summary = app(AttendanceService::class)->getStudentSemesterSummary($student);
        $clearance = app(AttendanceService::class)->getSemesterClearanceSummary();
        $row = collect($clearance['rows'])->firstWhere('student_id', $student->id);

        $this->assertSame(2, $summary['absence_count']);
        $this->assertSame('2 canned goods', $summary['penalty']['description']);
        $this->assertSame('moderate', $summary['penalty']['severity_level']);
        $this->assertSame('2 canned goods', $row['penalty']['description']);
    }
}
