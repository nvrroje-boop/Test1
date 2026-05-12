<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\EventAttendanceWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class EventAttendanceController extends Controller
{
    public function __construct(
        private readonly EventAttendanceWorkflowService $attendanceWorkflow,
    ) {
    }

    public function selfScan(Request $request, Event $event): RedirectResponse
    {
        $result = $this->attendanceWorkflow->recordSelfScan(
            $event,
            $request->user(),
            $request->string('token')->toString(),
            $request->input('expires'),
        );

        return redirect()
            ->route('student.events.show', $event->id)
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function selfScanJson(Request $request, Event $event): JsonResponse
    {
        $result = $this->attendanceWorkflow->recordSelfScan(
            $event,
            $request->user(),
            $request->string('token')->toString(),
            $request->input('expires'),
        );

        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'event_id' => $event->id,
        ], $result['status'] ?? ($result['success'] ? 200 : 422));
    }

    public function scanner(): View
    {
        return view('student.events.scanner');
    }
}
