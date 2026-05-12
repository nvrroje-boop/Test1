<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\StudentCredentialsMail;
use App\Models\EmailLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\SystemNotificationService;
use App\Support\AppUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class PasswordResetRequestController extends Controller
{
    public function index(): View
    {
        return view('admin.password-reset-requests.index', [
            'requests' => PasswordResetRequest::query()
                ->with(['user.role', 'reviewer:id,name'])
                ->latest()
                ->get(),
        ]);
    }

    public function approve(Request $request, PasswordResetRequest $passwordResetRequest, SystemNotificationService $notificationService): RedirectResponse
    {
        if ($passwordResetRequest->status !== PasswordResetRequest::STATUS_PENDING) {
            return back()->with('error', 'This password reset request is already processed.');
        }

        $student = $passwordResetRequest->user;

        if (! $student instanceof User) {
            return back()->with('error', 'Student account for this request is no longer available.');
        }

        if (blank($student->email)) {
            return back()->with('error', 'This student has no email address for password delivery.');
        }

        $newPassword = $this->generateTemporaryPassword();
        $originalPasswordHash = $student->getRawOriginal('password');

        $student->password = $newPassword;
        $student->must_change_password = false;
        $student->save();

        $sent = $this->sendResetPasswordMail($student->fresh(), $newPassword);

        if (! $sent) {
            DB::table('users')
                ->where('id', $student->id)
                ->update([
                    'password' => $originalPasswordHash,
                    'updated_at' => now(),
                ]);

            return back()->with('error', 'Password was not reset because the email could not be sent.');
        }

        $passwordResetRequest->update([
            'status' => PasswordResetRequest::STATUS_APPROVED,
            'reviewed_by_user_id' => $request->user()?->id,
            'reviewed_at' => now(),
            'admin_note' => 'Approved and new permanent password sent via email.',
        ]);

        $notificationService->createForUser(
            $student,
            'Password Reset Approved',
            'Your password reset was approved. Check your email for your new permanent password.',
            'password',
            route('student.profile'),
            null,
            $passwordResetRequest->id,
        );

        return back()->with('success', 'Password reset approved. New permanent password sent to student email.');
    }

    public function reject(Request $request, PasswordResetRequest $passwordResetRequest, SystemNotificationService $notificationService): RedirectResponse
    {
        if ($passwordResetRequest->status !== PasswordResetRequest::STATUS_PENDING) {
            return back()->with('error', 'This password reset request is already processed.');
        }

        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $passwordResetRequest->update([
            'status' => PasswordResetRequest::STATUS_REJECTED,
            'reviewed_by_user_id' => $request->user()?->id,
            'reviewed_at' => now(),
            'admin_note' => $validated['admin_note'] ?? 'Request rejected by administrator.',
        ]);

        if ($passwordResetRequest->user instanceof User) {
            $notificationService->createForUser(
                $passwordResetRequest->user,
                'Password Reset Rejected',
                'Your password reset request was rejected. Please contact admin for clarification.',
                'password',
                route('student.password-reset-requests.create'),
                null,
                $passwordResetRequest->id,
            );
        }

        return back()->with('success', 'Password reset request rejected.');
    }

    private function generateTemporaryPassword(): string
    {
        $upper = chr(random_int(65, 90));
        $lower = chr(random_int(97, 122));
        $digits = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $chars = str_split($upper . $lower . $digits);
        shuffle($chars);

        return implode('', $chars);
    }

    private function sendResetPasswordMail(User $student, string $plainPassword): bool
    {
        $subject = 'Your SSG Management System Password Reset';
        $message = 'Your password reset request was approved. Use the temporary password sent in this email.';

        try {
            Mail::to($student->email)->send(
                new StudentCredentialsMail(
                    studentName: $student->name,
                    studentEmail: $student->email,
                    temporaryPassword: $plainPassword,
                    loginUrl: AppUrl::route('login'),
                    studentQrToken: $student->qr_token,
                )
            );

            EmailLog::query()->create([
                'user_id' => $student->id,
                'email' => $student->email,
                'subject' => $subject,
                'message' => $message,
                'status' => 'sent',
                'email_type' => 'password_reset',
                'sent_at' => now(),
            ]);

            return true;
        } catch (Throwable $exception) {
            EmailLog::query()->create([
                'user_id' => $student->id,
                'email' => $student->email,
                'subject' => $subject,
                'message' => $message,
                'status' => 'failed',
                'email_type' => 'password_reset',
                'error_message' => $exception->getMessage(),
                'sent_at' => now(),
                'last_attempt_at' => now(),
            ]);

            return false;
        }
    }
}

