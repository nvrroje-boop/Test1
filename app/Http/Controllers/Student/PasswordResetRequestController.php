<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\SystemNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PasswordResetRequestController extends Controller
{
    public function create(Request $request): View
    {
        /** @var User $student */
        $student = $request->user();

        return view('student.password-reset-requests.create', [
            'latestRequests' => PasswordResetRequest::query()
                ->where('user_id', $student->id)
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    public function store(Request $request, SystemNotificationService $notificationService): RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $hasPending = PasswordResetRequest::query()
            ->where('user_id', $student->id)
            ->where('status', PasswordResetRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            return back()->with('error', 'You already have a pending password reset request.');
        }

        $resetRequest = PasswordResetRequest::query()->create([
            'user_id' => $student->id,
            'message' => $validated['message'],
            'status' => PasswordResetRequest::STATUS_PENDING,
        ]);

        $notificationService->broadcastToRole(
            'admin',
            'Password Reset Request',
            $student->name.' requested a password reset.',
            'password',
            route('admin.password-reset-requests.index'),
            null,
            $resetRequest->id,
        );

        return redirect()
            ->route('student.password-reset-requests.create')
            ->with('success', 'Password reset request submitted. Admin will review it soon.');
    }
}

