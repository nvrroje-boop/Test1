<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\SerializesModels;

class StudentCredentialsMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        protected string $studentName,
        protected string $studentEmail,
        protected string $temporaryPassword,
        protected string $loginUrl,
        protected ?string $studentQrToken = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your SSG Management System Access',
        );
    }

    public function content(): Content
    {
        $qrCodeService = app(\App\Services\QrCodeService::class);
        $student = \App\Models\User::where('qr_token', $this->studentQrToken)->first();
        $qrImage = $student ? $qrCodeService->getStudentIdentityQrImage($student) : null;

        return new Content(
            view: 'emails.student-credentials',
            with: [
                'studentName' => $this->studentName,
                'studentEmail' => $this->studentEmail,
                'temporaryPassword' => $this->temporaryPassword,
                'loginUrl' => $this->loginUrl,
                'studentQrImage' => $qrImage,
            ],
        );
    }
}
