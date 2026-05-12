<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;

class WorkflowEngineService
{
    public function __construct(
        private readonly ClearanceAutomationService $clearanceAutomationService,
        private readonly NotificationRuleEngineService $notificationRuleEngineService,
    ) {
    }

    public function onAttendanceRecorded(User $student, Event $event): void
    {
        $this->clearanceAutomationService->evaluateStudent($student);
        $this->notificationRuleEngineService->triggerAbsenceThresholdForStudent($student);
    }

    public function onPenaltyComplianceReviewed(User $student): void
    {
        $this->clearanceAutomationService->evaluateStudent($student);
    }

    public function onSemesterTimelineSync(): void
    {
        $this->clearanceAutomationService->evaluateAllStudentsInActiveSemester();
    }
}

