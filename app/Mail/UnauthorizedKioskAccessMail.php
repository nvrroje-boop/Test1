<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UnauthorizedKioskAccessMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        protected string $attemptingUserName,
        protected string $attemptingUserEmail,
        protected string $attemptingUserRole,
        protected string $kioskType,
        protected string $ipAddress,
        protected string $userAgent,
        protected string $timestamp,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '⚠️ Unauthorized Kiosk Access Attempt - ' . $this->kioskType . ' Portal',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.unauthorized-kiosk-access',
            with: [
                'attemptingUserName' => $this->attemptingUserName,
                'attemptingUserEmail' => $this->attemptingUserEmail,
                'attemptingUserRole' => $this->attemptingUserRole,
                'kioskType' => $this->kioskType,
                'ipAddress' => $this->ipAddress,
                'userAgent' => $this->userAgent,
                'timestamp' => $this->timestamp,
            ],
        );
    }
}
