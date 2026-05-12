<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\PenaltyComplianceService;
use App\Services\SystemNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PenaltyComplianceController extends Controller
{
    public function submitProof(
        Request $request,
        AttendanceService $attendanceService,
        PenaltyComplianceService $penaltyComplianceService,
        SystemNotificationService $notificationService,
    ): RedirectResponse {
        $validated = $request->validate([
            'proof_file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
        ]);

        /** @var User $student */
        $student = $request->user();
        $semesterSummary = $attendanceService->getStudentSemesterSummary($student);

        $compliance = $penaltyComplianceService->submitProof($student, $semesterSummary, $validated['proof_file']);

        $notificationService->broadcastToRole(
            'admin',
            'Penalty proof submitted',
            $student->name.' submitted penalty compliance proof for review.',
            'system',
            route('admin.reports.index'),
            null,
            $compliance->id,
        );

        return back()->with('success', 'Penalty proof uploaded. Please wait for admin review.');
    }
}
