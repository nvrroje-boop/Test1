<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\PenaltyCompliance;
use App\Models\PenaltyRule;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\CreatesSsgData;
use Tests\TestCase;

class PenaltyComplianceWorkflowTest extends TestCase
{
    use CreatesSsgData;
    use RefreshDatabase;

    public function test_student_can_submit_penalty_proof(): void
    {
        Storage::fake('public');

        $department = $this->createDepartment('BSIT');
        $section = $this->createSection($department, 1, 'A');
        $admin = $this->createUserWithRole(User::ROLE_ADMIN, ['department_id' => $department->id]);
        $student = $this->createUserWithRole(User::ROLE_STUDENT, [
            'department_id' => $department->id,
            'section_id' => $section->id,
        ]);

        $semester = Semester::query()->create([
            'name' => '1st Semester',
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->addDays(60)->toDateString(),
            'is_active' => true,
        ]);

        PenaltyRule::query()->create([
            'semester_id' => $semester->id,
            'min_absences' => 1,
            'max_absences' => 1,
            'severity_level' => 'minor',
            'penalty_description' => '2 pad papers',
            'is_active' => true,
        ]);

        $requiredEvent = Event::query()->create([
            'event_title' => 'Required Event',
            'event_description' => 'Required event description for testing.',
            'event_date' => now()->toDateString(),
            'event_time' => '09:00',
            'location' => 'Gym',
            'visibility' => 'public',
            'attendance_required' => true,
            'semester_id' => $semester->id,
            'created_by_user_id' => $admin->id,
        ]);

        Event::query()->create([
            'event_title' => 'Required Event 2',
            'event_description' => 'Another required event description for testing.',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '10:00',
            'location' => 'Auditorium',
            'visibility' => 'public',
            'attendance_required' => true,
            'semester_id' => $semester->id,
            'created_by_user_id' => $admin->id,
        ]);

        EventAttendance::query()->create([
            'event_id' => $requiredEvent->id,
            'user_id' => $student->id,
            'student_id' => $student->id,
            'status' => 'present',
            'token' => 'penalty-proof-submit-token',
            'scanned_at' => now(),
        ]);

        $this->actingAs($student)
            ->post(route('student.penalty-compliance.submit-proof'), [
                'proof_file' => UploadedFile::fake()->create('penalty-proof.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();

        $compliance = PenaltyCompliance::query()
            ->where('user_id', $student->id)
            ->where('semester_id', $semester->id)
            ->first();

        $this->assertNotNull($compliance);
        $this->assertSame(PenaltyCompliance::STATUS_PENDING, $compliance->status);
        $this->assertSame('2 pad papers', $compliance->penalty_description);
        $this->assertNotNull($compliance->proof_path);
        Storage::disk('public')->assertExists($compliance->proof_path);
    }

    public function test_admin_can_review_penalty_compliance(): void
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
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->addDays(60)->toDateString(),
            'is_active' => true,
        ]);

        $compliance = PenaltyCompliance::query()->create([
            'user_id' => $student->id,
            'semester_id' => $semester->id,
            'absence_count' => 2,
            'penalty_description' => '2 canned goods',
            'status' => PenaltyCompliance::STATUS_PENDING,
            'proof_path' => 'penalty-proofs/sample.pdf',
            'proof_submitted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.reports.penalty-compliance.review', $compliance->id), [
                'status' => 'completed',
                'admin_note' => 'Verified proof.',
            ])
            ->assertRedirect();

        $compliance->refresh();
        $this->assertSame(PenaltyCompliance::STATUS_COMPLETED, $compliance->status);
        $this->assertSame('Verified proof.', $compliance->admin_note);
        $this->assertNotNull($compliance->reviewed_at);
        $this->assertSame($admin->id, $compliance->reviewed_by_user_id);
    }
}
