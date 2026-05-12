<?php

namespace App\Http\Controllers;

use App\Models\EventAttendance;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function scan(Request $request, string $token, QrCodeService $qrCodeService): JsonResponse|RedirectResponse
    {
        // 1. Check if token is JSON (Digital Identity Format)
        $studentUuid = $token;
        if (str_starts_with($token, '{') && str_ends_with($token, '}')) {
            $data = json_decode($token, true);
            $studentUuid = $data['token'] ?? $token;
        } elseif (str_starts_with($token, 'student=')) {
            $studentUuid = str_replace('student=', '', $token);
        }

        // 2. Try Event-Specific QR first (Legacy/Explicit)
        $eventQr = $qrCodeService->validateQrToken($studentUuid);

        $student = null;
        $event = null;
        $qrTokenUsed = null;

        if ($eventQr) {
            $student = $eventQr->user;
            $event = $eventQr->event;
            $qrTokenUsed = $eventQr->token;
        } else {
            // 3. Permanent Student Identity QR
            $student = \App\Models\User::where('qr_token', $studentUuid)->first();
            
            if ($student) {
                // Security Check: Account Status
                if ($student->status !== 'active') {
                    return $this->failureResponse($request, 'This student account is currently ' . ($student->status ?: 'inactive') . '. Attendance cannot be recorded.', 403);
                }

                // Find active event today for this student
                $event = \App\Models\Event::query()
                    ->visibleToUser($student)
                    ->whereDate('event_date', '<=', today())
                    ->whereDate('event_date', '>=', today()->subDays(1))
                    ->orderByDesc('event_date')
                    ->orderBy('event_time')
                    ->first();
                
                if (!$event) {
                    return $this->failureResponse($request, 'No active event found for this student today.', 404);
                }
            }
        }

        if ($student === null || $event === null) {
            return $this->failureResponse($request, 'This QR code is invalid, expired, or belongs to an unregistered student.', 404);
        }

        // 4. Handle Time-In / Time-Out Logic with Time Windows
        $attendance = EventAttendance::query()
            ->where('event_id', $event->id)
            ->where(function ($query) use ($student): void {
                $query
                    ->where('student_id', $student->id)
                    ->orWhere('user_id', $student->id);
            })
            ->first();

        $now = now();
        $action = 'recorded';
        $status = 'present';

        // Validation Logic based on windows
        if (!$attendance) {
            // Attempting Time-In
            if ($event->time_in_start && $now->lt($event->time_in_start)) {
                return $this->failureResponse($request, 'Time-In has not started yet. Starts at ' . $event->time_in_start->format('h:i A'), 403);
            }
            if ($event->time_in_end && $now->gt($event->time_in_end)) {
                // If late but before time-out starts, maybe allow "Late" if we want, 
                // but user says "Rejected" if after window.
                return $this->failureResponse($request, 'Time-In window is closed. Ended at ' . $event->time_in_end->format('h:i A'), 403);
            }
            $action = 'Time-In recorded';
        } else {
            // Attempting Time-Out
            if ($attendance->time_out !== null) {
                return $this->failureResponse(
                    $request,
                    sprintf('%s has already completed attendance (Time-In & Time-Out) for %s.', $student->name, $event->event_title),
                    409,
                    true
                );
            }

            if ($event->time_out_start && $now->lt($event->time_out_start)) {
                return $this->failureResponse($request, 'Time-Out has not started yet. Starts at ' . $event->time_out_start->format('h:i A'), 403);
            }
            if ($event->time_out_end && $now->gt($event->time_out_end)) {
                return $this->failureResponse($request, 'Time-Out window is closed. Ended at ' . $event->time_out_end->format('h:i A'), 403);
            }
            $action = 'Time-Out recorded';
        }

        try {
            DB::transaction(function () use ($attendance, $student, $event, $qrTokenUsed, $request, &$action, $now, $status): void {
                if ($attendance) {
                    $attendance->update([
                        'time_out' => $now,
                        'last_scanned_at' => $now,
                        'scanned_by_user_id' => $request->user()?->id,
                    ]);
                } else {
                    EventAttendance::query()->create([
                        'event_id' => $event->id,
                        'user_id' => $student->id,
                        'student_id' => $student->id,
                        'token' => $qrTokenUsed,
                        'time_in' => $now,
                        'last_scanned_at' => $now,
                        'scanned_by_user_id' => $request->user()?->id,
                        'status' => $status,
                        'attendance_method' => 'kiosk',
                    ]);
                }

                $qrModel = \App\Models\EventQr::where('token', $qrTokenUsed)->first();
                if ($qrModel) {
                    $qrModel->markAsUsed();
                }
            });
        } catch (\Throwable $exception) {
            Log::error('Attendance scan failed', [
                'token' => $token,
                'event_id' => $event->id,
                'student_id' => $student->id,
                'message' => $exception->getMessage(),
            ]);

            return $this->failureResponse($request, 'Attendance could not be recorded. Please try again.', 500);
        }

        $message = sprintf(
            '%s for %s in %s.',
            $action,
            $student->name,
            $event->event_title,
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'action_label' => strtoupper($action),
                'type' => str_contains($action, 'Time-In') ? 'in' : 'out',
                'timestamp' => $now->format('h:i A'),
                'event' => [
                    'id' => $event->id,
                    'title' => $event->event_title,
                ],
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'student_number' => $student->student_number,
                    'course' => $student->course ?: 'N/A',
                    'department' => $student->department?->department_name ?: 'N/A',
                    'photo_url' => $student->profile_photo_url,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    public function showQr(string $token, QrCodeService $qrCodeService): View
    {
        $eventQr = $qrCodeService->validateQrToken($token);

        abort_if($eventQr === null, 404, 'This QR code is invalid, expired, or has already been used.');

        return view('attendance.qr', [
            'eventQr' => $eventQr,
            'imageUrl' => route('attendance.qr.image', ['token' => $token]),
            'downloadUrl' => route('attendance.qr.download', ['token' => $token]),
        ]);
    }

    public function qrImage(string $token, QrCodeService $qrCodeService): Response
    {
        $eventQr = $qrCodeService->validateQrToken($token);

        abort_if($eventQr === null, 404, 'This QR code is invalid, expired, or has already been used.');

        $downloadAsset = $qrCodeService->getQrDownloadableImageForEventQr($eventQr);

        abort_if(($downloadAsset['binary'] ?? '') === '' || ($downloadAsset['mime'] ?? '') === '', 404, 'QR image unavailable.');

        return response($downloadAsset['binary'], 200, [
            'Content-Type' => $downloadAsset['mime'],
            'Cache-Control' => 'private, max-age=300',
            'Content-Disposition' => 'inline; filename="attendance-qr.'.$downloadAsset['extension'].'"',
        ]);
    }

    public function downloadQr(string $token, QrCodeService $qrCodeService): Response
    {
        $eventQr = $qrCodeService->validateQrToken($token);

        abort_if($eventQr === null, 404, 'This QR code is invalid, expired, or has already been used.');

        $downloadAsset = $qrCodeService->getQrDownloadableImageForEventQr($eventQr);

        abort_if(($downloadAsset['binary'] ?? '') === '' || ($downloadAsset['mime'] ?? '') === '', 404, 'QR image unavailable.');

        return response($downloadAsset['binary'], 200, [
            'Content-Type' => $downloadAsset['mime'],
            'Content-Disposition' => 'attachment; filename="attendance-qr-'.$eventQr->user_id.'-'.$eventQr->event_id.'.'.$downloadAsset['extension'].'"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function kioskStatus(\App\Services\EventAttendanceWorkflowService $workflow): JsonResponse
    {
        // Find the most relevant active event for today
        $event = \App\Models\Event::query()
            ->whereDate('event_date', today())
            ->where('attendance_active', true)
            ->orderBy('event_time')
            ->first();

        if (!$event) {
            return response()->json([
                'active' => false,
                'message' => 'No active event sessions currently running.'
            ]);
        }

        $phase = $workflow->currentPhase($event);

        return response()->json([
            'active' => true,
            'event_title' => $event->event_title,
            'phase' => $phase['phase'],
            'status_label' => strtoupper(str_replace('_', ' ', $phase['phase'])),
            'message' => $phase['message'],
            'time_in' => $workflow->formatWindow($event, 'time_in'),
            'time_out' => $workflow->formatWindow($event, 'time_out'),
        ]);
    }

    private function failureResponse(Request $request, string $message, int $status, bool $duplicate = false): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'duplicate' => $duplicate,
            ], $status);
        }

        return back()->with($duplicate ? 'status' : 'error', $message);
    }
}
