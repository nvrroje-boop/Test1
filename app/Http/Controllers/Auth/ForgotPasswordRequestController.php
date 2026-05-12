<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\SystemNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ForgotPasswordRequestController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, SystemNotificationService $notificationService): RedirectResponse
    {
        $validated = $request->validate([
            'email'   => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        // Always respond generically to prevent email-enumeration attacks.
        $student = User::query()
            ->where('email', $validated['email'])
            ->whereHas('role', fn ($q) => $q->whereIn('role_name', ['Student', 'SSG Officer', 'Officer']))
            ->first();

        if ($student !== null) {
            // Prevent duplicate pending requests for the same account.
            $alreadyPending = PasswordResetRequest::query()
                ->where('user_id', $student->id)
                ->where('status', PasswordResetRequest::STATUS_PENDING)
                ->exists();

            if (! $alreadyPending) {
                $resetRequest = PasswordResetRequest::query()->create([
                    'user_id' => $student->id,
                    'message' => '[Login page request] ' . $validated['message'],
                    'status'  => PasswordResetRequest::STATUS_PENDING,
                ]);

                $notificationService->broadcastToRole(
                    'admin',
                    'Password Reset Request (Login Page)',
                    $student->name . ' submitted a password reset request from the login page.',
                    'password',
                    route('admin.password-reset-requests.index'),
                    null,
                    $resetRequest->id,
                );
            }
        }

        // Always redirect with success — never reveal if the email exists.
        return redirect()
            ->route('forgot-password')
            ->with('success', 'If that email is registered in our system, an administrator will be notified and will send a new password to it shortly.');
    }
}
