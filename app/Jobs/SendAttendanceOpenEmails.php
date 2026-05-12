<?php

namespace App\Jobs;

use App\Models\Event;
use App\Models\User;
use App\Mail\EventMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendAttendanceOpenEmails implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $eventId
    ) {}

    public function handle(): void
    {
        $event = Event::find($this->eventId);
        if (!$event) return;

        // Get eligible students
        $students = User::query()
            ->whereHas('role', fn($q) => $q->where('role_name', User::ROLE_STUDENT))
            ->when($event->visibility === 'private' && $event->department_id, function($q) use ($event) {
                return $q->where('department_id', $event->department_id);
            })
            ->whereNotNull('email')
            ->get();

        foreach ($students as $student) {
            // We use Mail::to()->queue() to ensure each email is a separate job
            // This prevents one large job from timing out
            Mail::to($student->email)->queue(new EventMail(
                $event, 
                $student->name, 
                $student->qr_token
            ));
        }
    }
}
