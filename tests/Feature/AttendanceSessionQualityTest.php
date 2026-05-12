<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesSsgData;
use Tests\TestCase;

class AttendanceSessionQualityTest extends TestCase
{
    use CreatesSsgData;
    use RefreshDatabase;

    public function test_placeholder_session_names_are_not_returned_in_session_lists(): void
    {
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);

        Event::query()->create([
            'event_title' => 'Campus Leadership Forum',
            'event_description' => 'Leadership forum discussion for student officers and class representatives.',
            'event_date' => now()->addDay()->toDateString(),
            'event_time' => '10:00',
            'location' => 'Main Hall',
            'visibility' => 'public',
            'attendance_required' => true,
            'created_by_user_id' => $admin->id,
        ]);

        Event::query()->create([
            'event_title' => 'adadadadadadad',
            'event_description' => 'Invalid placeholder title event for test data cleanup checks.',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '13:00',
            'location' => 'Gymnasium',
            'visibility' => 'public',
            'attendance_required' => true,
            'created_by_user_id' => $admin->id,
        ]);

        $sessions = app(AttendanceService::class)->getSessions(10);
        $titles = array_column($sessions, 'event');

        $this->assertContains('Campus Leadership Forum', $titles);
        $this->assertNotContains('adadadadadadad', $titles);
    }
}
