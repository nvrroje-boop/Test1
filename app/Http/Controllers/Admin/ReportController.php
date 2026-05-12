<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\ClearanceEvaluation;
use App\Models\Department;
use App\Models\EmailLog;
use App\Models\Event;
use App\Services\AttendanceService;
use App\Services\PenaltyComplianceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(
        Request $request,
        AttendanceService $attendanceService,
        PenaltyComplianceService $penaltyComplianceService
    ): View
    {
        $reportData = $this->buildReportData($request, $attendanceService, $penaltyComplianceService);

        return view('admin.reports.index', $reportData);
    }

    public function exportCsv(
        Request $request,
        AttendanceService $attendanceService,
        PenaltyComplianceService $penaltyComplianceService
    ): StreamedResponse {
        $reportData = $this->buildReportData($request, $attendanceService, $penaltyComplianceService);
        $rows = $reportData['clearanceSummary']['rows'];
        $filename = 'clearance-report-'.now()->format('Ymd-His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = static function () use ($rows): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");

            fputcsv($stream, [
                'Student Name',
                'Student Number',
                'Department',
                'Section',
                'Required Events',
                'Present',
                'Absences',
                'Attendance Rate',
                'Penalty',
                'Penalty Severity',
                'Clearance Status',
                'Penalty Status',
                'Proof Submitted At',
                'Admin Note',
            ]);

            foreach ($rows as $row) {
                fputcsv($stream, [
                    $row['name'],
                    $row['student_number'],
                    $row['department'],
                    $row['section'],
                    $row['required_events'],
                    $row['present_count'],
                    $row['absence_count'],
                    $row['attendance_rate'],
                    $row['penalty']['description'] ?? 'None',
                    $row['penalty']['severity_level'] ?? '',
                    $row['clearance_status'] ?? 'for_review',
                    $row['penalty_workflow']['status_label'] ?? 'Not required',
                    $row['penalty_workflow']['proof_submitted_at'] ?? '',
                    $row['penalty_workflow']['admin_note'] ?? '',
                ]);
            }

            fclose($stream);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportXlsx(
        Request $request,
        AttendanceService $attendanceService,
        PenaltyComplianceService $penaltyComplianceService
    ): StreamedResponse {
        $reportData = $this->buildReportData($request, $attendanceService, $penaltyComplianceService);
        $rows = $reportData['clearanceSummary']['rows'];
        $filename = 'clearance-report-'.now()->format('Ymd-His').'.xls';

        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = static function () use ($rows): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fwrite($stream, implode("\t", [
                'Student Name',
                'Student Number',
                'Department',
                'Section',
                'Required Events',
                'Present',
                'Absences',
                'Attendance Rate',
                'Penalty',
                'Penalty Severity',
                'Clearance Status',
                'Penalty Status',
                'Proof Submitted At',
                'Admin Note',
            ])."\n");

            foreach ($rows as $row) {
                $columns = [
                    $row['name'],
                    $row['student_number'],
                    $row['department'],
                    $row['section'],
                    (string) $row['required_events'],
                    (string) $row['present_count'],
                    (string) $row['absence_count'],
                    $row['attendance_rate'],
                    $row['penalty']['description'] ?? 'None',
                    $row['penalty']['severity_level'] ?? '',
                    $row['clearance_status'] ?? 'for_review',
                    $row['penalty_workflow']['status_label'] ?? 'Not required',
                    $row['penalty_workflow']['proof_submitted_at'] ?? '',
                    $row['penalty_workflow']['admin_note'] ?? '',
                ];

                $escaped = array_map(
                    static fn (string $value): string => str_replace(["\t", "\r", "\n"], ' ', $value),
                    $columns,
                );

                fwrite($stream, implode("\t", $escaped)."\n");
            }

            fclose($stream);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf(
        Request $request,
        AttendanceService $attendanceService,
        PenaltyComplianceService $penaltyComplianceService
    ): Response {
        $reportData = $this->buildReportData($request, $attendanceService, $penaltyComplianceService);

        return response()
            ->view('admin.reports.exports.clearance-pdf', $reportData)
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function buildReportData(
        Request $request,
        AttendanceService $attendanceService,
        PenaltyComplianceService $penaltyComplianceService
    ): array {
        $highestAttendanceEvent = Event::query()
            ->withCount('attendances')
            ->orderByDesc('attendances_count')
            ->first();

        $mostEngagedDepartment = Department::query()
            ->with(['users.eventAttendances'])
            ->get()
            ->sortByDesc(fn (Department $department) => $department->users
                ->sum(fn ($user) => $user->eventAttendances->count()))
            ->first();

        $currentMonth = now()->format('F Y');
        $monthlyEmailCount = EmailLog::query()
            ->whereYear('sent_at', now()->year)
            ->whereMonth('sent_at', now()->month)
            ->count();
        $clearanceSummary = $attendanceService->getSemesterClearanceSummary();

        $search = trim($request->string('q')->toString());
        $department = $request->string('department')->toString();
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString() ?: 'absences_desc';

        $hydratedRows = $penaltyComplianceService->hydrateClearanceRows(
            array_map(function (array $row) use ($clearanceSummary): array {
                $row['semester_id'] = $clearanceSummary['semester_id'] ?? null;

                return $row;
            }, $clearanceSummary['rows']),
            $clearanceSummary['semester_id'] ?? null,
        );

        $rows = collect($hydratedRows)
            ->when($search !== '', function (Collection $collection) use ($search): Collection {
                return $collection->filter(function (array $row) use ($search): bool {
                    return str_contains(strtolower($row['name']), strtolower($search))
                        || str_contains(strtolower($row['student_number']), strtolower($search))
                        || str_contains(strtolower($row['section']), strtolower($search));
                });
            })
            ->when($department !== '', fn (Collection $collection) => $collection->where('department', $department))
            ->when($status === 'with_absences', fn (Collection $collection) => $collection->filter(fn (array $row): bool => $row['absence_count'] > 0))
            ->when($status === 'cleared', fn (Collection $collection) => $collection->filter(fn (array $row): bool => $row['absence_count'] === 0))
            ->when($status === 'pending_penalty', fn (Collection $collection) => $collection->filter(fn (array $row): bool => ($row['penalty_workflow']['status'] ?? '') === 'pending'))
            ->when($status === 'completed_penalty', fn (Collection $collection) => $collection->filter(fn (array $row): bool => ($row['penalty_workflow']['status'] ?? '') === 'completed'))
            ->when($status === 'rejected_penalty', fn (Collection $collection) => $collection->filter(fn (array $row): bool => ($row['penalty_workflow']['status'] ?? '') === 'rejected'));

        $rows = match ($sort) {
            'name_asc' => $rows->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
            'name_desc' => $rows->sortByDesc('name', SORT_NATURAL | SORT_FLAG_CASE),
            'absences_asc' => $rows->sortBy('absence_count'),
            default => $rows->sortByDesc('absence_count'),
        };

        $filteredRows = $rows->values()->all();
        $evaluationByStudent = collect();
        if (($clearanceSummary['semester_id'] ?? null) !== null) {
            $evaluationByStudent = ClearanceEvaluation::query()
                ->where('semester_id', $clearanceSummary['semester_id'])
                ->get(['user_id', 'status'])
                ->keyBy('user_id');
        }

        $filteredRows = array_map(function (array $row) use ($evaluationByStudent): array {
            $clearanceStatus = $evaluationByStudent->get($row['student_id'])?->status ?? 'for_review';
            $row['clearance_status'] = $clearanceStatus;
            return $row;
        }, $filteredRows);

        $departmentOptions = collect($hydratedRows)
            ->pluck('department')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'reports' => [
                ['name' => 'Attendance Summary', 'period' => $currentMonth, 'status' => 'Ready'],
                ['name' => 'Announcement Inventory', 'period' => 'All Time', 'status' => Announcement::query()->exists() ? 'Ready' : 'No Data'],
                ['name' => 'Email Delivery Log', 'period' => $currentMonth, 'status' => $monthlyEmailCount > 0 ? 'Ready' : 'No Data'],
                ['name' => 'Semester Clearance Summary', 'period' => $clearanceSummary['label'], 'status' => $clearanceSummary['student_count'] > 0 ? 'Ready' : 'No Data'],
            ],
            'highlights' => [
                'Highest attendance event' => $highestAttendanceEvent?->event_title ?? 'No attendance data yet',
                'Most engaged department' => $mostEngagedDepartment?->department_name ?? 'No department activity yet',
                'Emails logged this month' => (string) $monthlyEmailCount,
                'Students with absences this semester' => (string) collect($filteredRows)->filter(fn (array $row): bool => $row['absence_count'] > 0)->count(),
                'Clearance mode status' => ($clearanceSummary['clearance_mode'] ?? false) ? 'Active' : 'Inactive',
            ],
            'clearanceSummary' => [
                ...$clearanceSummary,
                'rows' => $filteredRows,
                'student_count' => count($filteredRows),
                'total_present_count' => collect($filteredRows)->sum('present_count'),
                'total_absence_count' => collect($filteredRows)->sum('absence_count'),
                'students_with_absences' => collect($filteredRows)->filter(fn (array $row): bool => $row['absence_count'] > 0)->count(),
            ],
            'filters' => [
                'q' => $search,
                'department' => $department,
                'status' => $status,
                'sort' => $sort,
            ],
            'departmentOptions' => $departmentOptions,
        ];
    }
}
