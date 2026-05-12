<?php

namespace App\Services;

use App\Models\PenaltyCompliance;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PenaltyComplianceService
{
    public function __construct(
        private readonly WorkflowEngineService $workflowEngineService,
    ) {
    }

    public function getStudentWorkflow(User $student, array $semesterSummary): array
    {
        $semesterId = $semesterSummary['semester_id'] ?? null;
        $penalty = $semesterSummary['penalty'] ?? [];
        $requiresPenalty = filled($penalty['description'] ?? null);

        if (! $requiresPenalty || $semesterId === null) {
            return [
                'required' => false,
                'status' => 'not_required',
                'status_label' => 'Not required',
                'description' => null,
                'severity_level' => null,
                'proof_url' => null,
                'proof_submitted_at' => null,
                'admin_note' => null,
                'compliance_id' => null,
            ];
        }

        $compliance = PenaltyCompliance::query()
            ->where('user_id', $student->id)
            ->where('semester_id', $semesterId)
            ->first();

        if ($compliance !== null) {
            $this->syncComplianceFromSummary($compliance, $semesterSummary);
        }

        return $this->payloadFromCompliance($compliance, $semesterSummary);
    }

    public function submitProof(User $student, array $semesterSummary, UploadedFile $proofFile): PenaltyCompliance
    {
        $semesterId = $semesterSummary['semester_id'] ?? null;
        $penalty = $semesterSummary['penalty'] ?? [];
        $requiresPenalty = filled($penalty['description'] ?? null);

        if (! $requiresPenalty || $semesterId === null) {
            abort(422, 'No attendance penalty is currently assigned for this semester.');
        }

        $path = $proofFile->store('penalty-proofs/'.$semesterId, 'public');

        $compliance = PenaltyCompliance::query()->firstOrNew([
            'user_id' => $student->id,
            'semester_id' => $semesterId,
        ]);

        if (filled($compliance->proof_path) && $compliance->proof_path !== $path) {
            Storage::disk('public')->delete($compliance->proof_path);
        }

        $compliance->fill([
            'penalty_rule_id' => $penalty['id'] ?? null,
            'absence_count' => (int) ($semesterSummary['absence_count'] ?? 0),
            'penalty_description' => $penalty['description'] ?? null,
            'status' => PenaltyCompliance::STATUS_PENDING,
            'proof_path' => $path,
            'proof_submitted_at' => now(),
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
            'admin_note' => null,
        ]);
        $compliance->save();

        $this->workflowEngineService->onPenaltyComplianceReviewed($student);

        return $compliance->fresh();
    }

    public function review(PenaltyCompliance $compliance, User $reviewer, string $status, ?string $note = null): PenaltyCompliance
    {
        $compliance->fill([
            'status' => $status,
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'admin_note' => $note,
        ]);
        $compliance->save();

        $this->workflowEngineService->onPenaltyComplianceReviewed($compliance->user);

        return $compliance->fresh();
    }

    public function hydrateClearanceRows(array $rows, ?int $semesterId): array
    {
        if ($semesterId === null) {
            return array_map(fn (array $row): array => $this->withWorkflowPayload($row, null), $rows);
        }

        $userIds = collect($rows)->pluck('student_id')->filter()->values()->all();
        $compliances = PenaltyCompliance::query()
            ->where('semester_id', $semesterId)
            ->whereIn('user_id', $userIds)
            ->get()
            ->keyBy('user_id');

        return array_map(function (array $row) use ($compliances): array {
            /** @var PenaltyCompliance|null $compliance */
            $compliance = $compliances->get($row['student_id']);

            return $this->withWorkflowPayload($row, $compliance);
        }, $rows);
    }

    private function syncComplianceFromSummary(PenaltyCompliance $compliance, array $semesterSummary): void
    {
        $penalty = $semesterSummary['penalty'] ?? [];

        $compliance->fill([
            'penalty_rule_id' => $penalty['id'] ?? null,
            'absence_count' => (int) ($semesterSummary['absence_count'] ?? $compliance->absence_count),
            'penalty_description' => $penalty['description'] ?? null,
        ]);
        $compliance->save();
    }

    private function withWorkflowPayload(array $row, ?PenaltyCompliance $compliance): array
    {
        $summary = [
            'semester_id' => $row['semester_id'] ?? null,
            'absence_count' => $row['absence_count'] ?? 0,
            'penalty' => $row['penalty'] ?? ['id' => null, 'description' => null, 'severity_level' => null],
        ];

        $row['penalty_workflow'] = $this->payloadFromCompliance($compliance, $summary);

        return $row;
    }

    private function payloadFromCompliance(?PenaltyCompliance $compliance, array $semesterSummary): array
    {
        $penalty = $semesterSummary['penalty'] ?? [];
        $requiresPenalty = filled($penalty['description'] ?? null);

        if (! $requiresPenalty) {
            return [
                'required' => false,
                'status' => 'not_required',
                'status_label' => 'Not required',
                'description' => null,
                'severity_level' => null,
                'proof_url' => null,
                'proof_submitted_at' => null,
                'admin_note' => null,
                'compliance_id' => null,
            ];
        }

        $status = $compliance?->status ?? PenaltyCompliance::STATUS_PENDING;

        return [
            'required' => true,
            'status' => $status,
            'status_label' => match ($status) {
                PenaltyCompliance::STATUS_COMPLETED => 'Completed',
                PenaltyCompliance::STATUS_REJECTED => 'Rejected',
                default => 'Pending',
            },
            'description' => $penalty['description'] ?? $compliance?->penalty_description,
            'severity_level' => $penalty['severity_level'] ?? null,
            'proof_url' => filled($compliance?->proof_path) ? Storage::disk('public')->url($compliance->proof_path) : null,
            'proof_submitted_at' => $compliance?->proof_submitted_at?->format('M d, Y h:i A'),
            'admin_note' => $compliance?->admin_note,
            'compliance_id' => $compliance?->id,
        ];
    }
}
