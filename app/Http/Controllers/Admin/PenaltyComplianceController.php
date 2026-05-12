<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PenaltyCompliance;
use App\Models\User;
use App\Services\PenaltyComplianceService;
use App\Services\SystemNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PenaltyComplianceController extends Controller
{
    public function review(
        Request $request,
        PenaltyCompliance $penaltyCompliance,
        PenaltyComplianceService $penaltyComplianceService,
        SystemNotificationService $notificationService,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'in:completed,rejected'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $updated = $penaltyComplianceService->review(
            $penaltyCompliance,
            $admin,
            $validated['status'],
            $validated['admin_note'] ?? null,
        );

        $notificationService->createForUser(
            $updated->user,
            'Penalty compliance reviewed',
            $validated['status'] === 'completed'
                ? 'Your penalty compliance has been approved.'
                : 'Your penalty compliance was rejected. Please upload a new proof.',
            'system',
            route('student.attendance.index'),
            null,
            $updated->id,
        );

        return back()->with('success', 'Penalty compliance status updated.');
    }
}
