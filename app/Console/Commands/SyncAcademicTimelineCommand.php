<?php

namespace App\Console\Commands;

use App\Models\Semester;
use App\Services\AcademicTimelineService;
use App\Services\SystemNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SyncAcademicTimelineCommand extends Command
{
    protected $signature = 'academic-timeline:sync';

    protected $description = 'Synchronize the active semester and dispatch timeline notifications.';

    public function handle(AcademicTimelineService $timelineService, SystemNotificationService $notificationService): int
    {
        $previous = Semester::query()->where('is_active', true)->first();
        $active = $timelineService->syncActiveSemester();

        if ($active !== null && $previous?->id !== $active->id) {
            $message = 'The active semester is now '.$active->name.'. Please review your attendance requirements.';

            $notificationService->broadcastToRole('student', 'Semester started', $message, 'system', route('student.dashboard'), null, $active->id);
            $notificationService->broadcastToRole('admin', 'Semester started', $message, 'system', route('admin.dashboard'), null, $active->id);
            $notificationService->broadcastToRole('ssg', 'Semester started', $message, 'system', route('officer.dashboard'), null, $active->id);
        }

        if ($active !== null) {
            $clearanceMode = $timelineService->isClearanceMode($active);
            $cacheKey = 'academic_timeline_clearance_notified_'.$active->id;
            $wasActive = (bool) Cache::get($cacheKey, false);

            if ($clearanceMode && ! $wasActive) {
                $notificationService->broadcastToRole(
                    'student',
                    'Clearance week started',
                    'Please review your semester attendance and penalty status.',
                    'system',
                    route('student.dashboard'),
                    null,
                    $active->id,
                );
            }

            Cache::put($cacheKey, $clearanceMode, now()->addYear());
        }

        app(\App\Services\WorkflowEngineService::class)->onSemesterTimelineSync();

        $this->info('Academic timeline sync completed.');

        return self::SUCCESS;
    }
}
