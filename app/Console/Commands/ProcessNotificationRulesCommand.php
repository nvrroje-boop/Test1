<?php

namespace App\Console\Commands;

use App\Services\NotificationRuleEngineService;
use Illuminate\Console\Command;

class ProcessNotificationRulesCommand extends Command
{
    protected $signature = 'notifications:process-rules';

    protected $description = 'Process rule-based notifications such as event reminders.';

    public function handle(NotificationRuleEngineService $engine): int
    {
        $eventReminders = $engine->processEventReminders();

        $this->info("Notification rules processed. Event reminders dispatched: {$eventReminders}");

        return self::SUCCESS;
    }
}

