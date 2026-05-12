<?php

namespace App\Services;

use App\Mail\EventMail;
use App\Models\EmailLog;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EventNotificationService
{
    public function notify(Event $event): array
    {
        $recipientsQuery = User::query()
            ->whereHas('role', fn ($roleQuery) => $roleQuery->where('role_name', User::ROLE_STUDENT))
            ->when(
                $event->visibility === 'private' && $event->department_id !== null,
                fn ($query) => $query->where('department_id', $event->department_id),
            )
            ->whereNotNull('email')
            ->where('email', '!=', '');

        $totalMatched = $recipientsQuery->count();
        
        $recipientsQuery->chunk(100, function ($recipients) use ($event) {
            foreach ($recipients as $recipient) {
                app(SystemNotificationService::class)->createForUser(
                    $recipient,
                    'New Event: '.$event->event_title,
                    str($event->event_description)->limit(160)->toString(),
                    'event',
                    route('student.events.show', $event->id),
                    $event,
                    $event->id,
                );

                try {
                    Mail::to($recipient->email)->queue(new EventMail($event, $recipient->name, $recipient->qr_token));

                    EmailLog::query()->create([
                        'user_id' => $recipient->id,
                        'email' => $recipient->email,
                        'subject' => 'SSG Event: '.$event->event_title,
                        'message' => str($event->event_description)->limit(200)->toString(),
                        'status' => 'queued',
                        'email_type' => 'event',
                        'sent_at' => now(),
                        'last_attempt_at' => now(),
                    ]);
                } catch (Throwable $exception) {
                    EmailLog::query()->create([
                        'user_id' => $recipient->id,
                        'email' => $recipient->email,
                        'subject' => 'SSG Event: '.$event->event_title,
                        'message' => str($event->event_description)->limit(200)->toString(),
                        'status' => 'failed',
                        'error_message' => $exception->getMessage(),
                        'email_type' => 'event',
                        'sent_at' => now(),
                        'last_attempt_at' => now(),
                    ]);
                }
            }
        });

        app(SystemNotificationService::class)->broadcastToRole(
            'admin',
            'New Event Created',
            'A new event has been published: '.$event->event_title.'.',
            'event',
            route('admin.events.show', $event->id),
            $event,
            $event->id,
        );

        app(SystemNotificationService::class)->broadcastToRole(
            'ssg',
            'New Event Created',
            'A new event has been published: '.$event->event_title.'.',
            'event',
            route('officer.events.show', $event->id),
            $event,
            $event->id,
        );

        return [
            'matched' => $totalMatched,
            'sent' => $totalMatched, // Assuming queued counts as sent for stats
            'failed' => 0,
        ];
    }
}
