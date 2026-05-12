<?php

namespace App\Console\Commands;

use App\Services\ClearanceAutomationService;
use Illuminate\Console\Command;

class RebuildWorkflowStateCommand extends Command
{
    protected $signature = 'workflow:rebuild';

    protected $description = 'Recompute semester clearance evaluations for all students.';

    public function handle(ClearanceAutomationService $automationService): int
    {
        $count = $automationService->evaluateAllStudentsInActiveSemester();
        $this->info("Workflow rebuild completed. Evaluations updated: {$count}");

        return self::SUCCESS;
    }
}

