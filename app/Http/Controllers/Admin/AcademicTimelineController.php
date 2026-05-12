<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClearancePeriod;
use App\Models\PenaltyRule;
use App\Models\Semester;
use App\Services\AcademicTimelineService;
use App\Services\SystemNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AcademicTimelineController extends Controller
{
    public function index(AcademicTimelineService $timelineService): View
    {
        $activeSemester = $timelineService->getActiveSemester();

        return view('admin.academic-timeline.index', [
            'activeSemester' => $activeSemester,
            'clearanceMode' => $timelineService->isClearanceMode($activeSemester),
            'semesters' => Semester::query()
                ->with(['clearancePeriods', 'penaltyRules' => fn ($query) => $query->orderBy('min_absences')])
                ->orderByDesc('start_date')
                ->get(),
            'globalPenaltyRules' => PenaltyRule::query()
                ->whereNull('semester_id')
                ->orderBy('min_absences')
                ->get(),
        ]);
    }

    public function storeSemester(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $semester = Semester::query()->create([
            'name' => $validated['name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        if ($semester->is_active) {
            Semester::query()
                ->where('id', '!=', $semester->id)
                ->update(['is_active' => false]);
        }

        return back()->with('success', 'Semester saved successfully.');
    }

    public function setActiveSemester(Semester $semester, SystemNotificationService $notificationService): RedirectResponse
    {
        Semester::query()->where('is_active', true)->update(['is_active' => false]);
        $semester->forceFill(['is_active' => true])->save();

        $notificationService->broadcastToRole(
            'student',
            'New active semester',
            'The active semester is now '.$semester->name.'.',
            'system',
            route('student.dashboard'),
            null,
            $semester->id,
        );

        return back()->with('success', 'Active semester updated.');
    }

    public function storeClearancePeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        ClearancePeriod::query()->create($validated);

        return back()->with('success', 'Clearance period saved.');
    }

    public function destroyClearancePeriod(ClearancePeriod $clearancePeriod): RedirectResponse
    {
        $clearancePeriod->delete();

        return back()->with('success', 'Clearance period removed.');
    }

    public function storePenaltyRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['nullable', 'integer', 'exists:semesters,id'],
            'min_absences' => ['required', 'integer', 'min:1'],
            'max_absences' => ['required', 'integer', 'gte:min_absences'],
            'severity_level' => ['nullable', 'in:minor,moderate,severe'],
            'penalty_description' => ['required', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        PenaltyRule::query()->create([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', 'Penalty rule saved.');
    }

    public function destroyPenaltyRule(PenaltyRule $penaltyRule): RedirectResponse
    {
        $penaltyRule->delete();

        return back()->with('success', 'Penalty rule removed.');
    }
}
