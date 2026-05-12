<?php

namespace App\Jobs;

use App\Mail\EventQrMail;
use App\Models\Event;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendEventQrEmails implements ShouldQueue
{
    use Dispatchable, Queueable, InteractsWithQueue, SerializesModels;

    public function __construct(
        public Event $event
    ) {
        $this->onQueue('default');
    }

    public function handle(): void
    {
        try {
            $studentsQuery = User::query()
                ->whereHas('eventQrs', function ($query) {
                    $query->where('event_id', $this->event->id)
                        ->whereNull('used_at')
                        ->where('expires_at', '>', now());
                })
                ->whereNotNull('email')
                ->where('email', '!=', '');

            $total = $studentsQuery->count();
            Log::info("Dispatching QR email jobs for event {$this->event->id} to {$total} students.");

            $studentsQuery->chunk(100, function ($students) {
                foreach ($students as $student) {
                    // Since EventQrMail implements ShouldQueue, 
                    // calling Mail::to()->send() will automatically push to queue.
                    // But we use ->queue() to be explicit and faster in the loop.
                    Mail::to($student->email)->queue(new EventQrMail($this->event, $student));
                }
            });

            Log::info("All QR email jobs for event {$this->event->id} have been pushed to the queue.");
        } catch (\Throwable $e) {
            Log::error("Failed to dispatch QR email jobs for event {$this->event->id}: ".$e->getMessage());
            throw $e;
        }
    }
}
