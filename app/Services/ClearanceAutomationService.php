<?php

namespace App\Services;

use App\Models\ClearanceEvaluation;
use App\Models\PenaltyCompliance;
use App\Models\User;

class ClearanceAutomationService
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly AcademicTimelineService $timelineService,
    ) {
    }

    public function evaluateStudent(User $student): ?ClearanceEvaluation
    {
        $summary = $this->attendanceService->getStudentSemesterSummary($student);
        $semesterId = $summary['semester_id'] ?? null;

        if ($semesterId === null) {
            return null;
        }

        $compliance = PenaltyCompliance::query()
            ->where('user_id', $student->id)
            ->where('semester_id', $semesterId)
            ->first();

        $penaltyRequired = filled($summary['penalty']['description'] ?? null);
        $penaltyStatus = $penaltyRequired ? ($compliance?->status ?? PenaltyCompliance::STATUS_PENDING) : 'not_required';
        $clearanceMode = (bool) ($summary['clearance_mode'] ?? false);

        $status = $this->resolveStatus(
            absenceCount: (int) ($summary['absence_count'] ?? 0),
            penaltyRequired: $penaltyRequired,
            penaltyStatus: $penaltyStatus,
            clearanceMode: $clearanceMode,
        );

        return ClearanceEvaluation::query()->updateOrCreate(
            [
                'user_id' => $student->id,
                'semester_id' => $semesterId,
            ],
            [
                'status' => $status,
                'required_events' => (int) ($summary['required_events'] ?? 0),
                'present_count' => (int) ($summary['present_count'] ?? 0),
                'absence_count' => (int) ($summary['absence_count'] ?? 0),
                'attendance_rate' => (string) ($summary['attendance_rate'] ?? '0%'),
                'penalty_status' => $penaltyStatus,
                'clearance_mode' => $clearanceMode,
                'meta' => [
                    'semester_label' => $summary['label'] ?? null,
                    'penalty' => $summary['penalty'] ?? null,
                ],
                'evaluated_at' => now(),
            ],
        );
    }

    public function evaluateAllStudentsInActiveSemester(): int
    {
        $students = User::query()
            ->whereHas('role', fn ($roleQuery) => $roleQuery->where('role_name', User::ROLE_STUDENT))
            ->get();

        $count = 0;
        foreach ($students as $student) {
            $evaluation = $this->evaluateStudent($student);
            if ($evaluation !== null) {
                $count++;
            }
        }

        return $count;
    }

    private function resolveStatus(int $absenceCount, bool $penaltyRequired, string $penaltyStatus, bool $clearanceMode): string
    {
        if (! $clearanceMode) {
            return ClearanceEvaluation::STATUS_FOR_REVIEW;
        }

        if ($absenceCount <= 0 && ! $penaltyRequired) {
            return ClearanceEvaluation::STATUS_CLEARED;
        }

        if ($penaltyRequired && $penaltyStatus === PenaltyCompliance::STATUS_COMPLETED) {
            return ClearanceEvaluation::STATUS_CLEARED;
        }

        if ($penaltyRequired && $penaltyStatus === PenaltyCompliance::STATUS_REJECTED) {
            return ClearanceEvaluation::STATUS_NOT_CLEARED;
        }

        return ClearanceEvaluation::STATUS_FOR_REVIEW;
    }
}

