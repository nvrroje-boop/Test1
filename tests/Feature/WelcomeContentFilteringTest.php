<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomeContentFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_hides_placeholder_announcements_and_events(): void
    {
        $author = User::factory()->create();

        Announcement::query()->create([
            'title' => 'Campus Orientation Update',
            'message' => 'Please attend the student orientation briefing at the gymnasium on Friday for updated schedules and requirements.',
            'description' => 'Official orientation reminder for all first-year students.',
            'visibility' => 'public',
            'created_by_user_id' => $author->id,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        Announcement::query()->create([
            'title' => 'adadadadad',
            'message' => 'fnsuifWUFBOI fnsuifWUFBOI fnsuifWUFBOI fnsuifWUFBOI',
            'description' => 'sample data',
            'visibility' => 'public',
            'created_by_user_id' => $author->id,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        Event::query()->create([
            'event_title' => 'General Assembly for Student Leaders',
            'event_description' => 'The student leadership assembly will discuss semester projects, attendance timelines, and officer coordination.',
            'event_date' => now()->addDay()->toDateString(),
            'event_time' => '09:00',
            'location' => 'CPSU Main Hall',
            'visibility' => 'public',
            'attendance_required' => true,
            'created_by_user_id' => $author->id,
        ]);

        Event::query()->create([
            'event_title' => 'fnsuifWUFBOI',
            'event_description' => 'adadadadad adadadadad adadadadad adadadadad',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '10:00',
            'location' => 'Main Hall',
            'visibility' => 'public',
            'attendance_required' => false,
            'created_by_user_id' => $author->id,
        ]);

        $this->get(route('welcome'))
            ->assertOk()
            ->assertSee('Campus Orientation Update')
            ->assertSee('General Assembly for Student Leaders')
            ->assertDontSee('adadadadad')
            ->assertDontSee('fnsuifWUFBOI');
    }
}
