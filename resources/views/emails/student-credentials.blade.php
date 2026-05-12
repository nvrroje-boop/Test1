@extends('emails.layout')

@section('content')
    <div class="greeting">Hello {{ $studentName }},</div>

    <div class="content">
        <p>Your SSG Management System account is ready. Use the credentials below to sign in to the portal.</p>

        <div class="info-box">
            <strong>Email:</strong> {{ $studentEmail }}<br>
            <strong>Password:</strong> <span style="font-size: 1.1em; font-weight: 700; letter-spacing: 0.04em;">{{ $temporaryPassword }}</span>
        </div>

        <div class="section-title" style="margin-top: 30px; border-top: 1px solid #ecf0f1; padding-top: 20px;">Your Attendance Pass</div>
        <p>Your account includes a permanent QR pass. You MUST present this QR code at any SSG event for attendance tracking (Time-In and Time-Out).</p>

        @if(!empty($studentQrImage))
            <div style="text-align: center; margin: 20px 0; background: #fdfdfd; padding: 20px; border: 1px solid #eee; border-radius: 12px;">
                <img src="{{ $studentQrImage }}" alt="Your Student QR Pass" style="width: 200px; height: 200px;">
                <p style="font-size: 12px; color: #7f8c8d; margin-top: 10px;">Unique Student ID Pass</p>
            </div>
        @else
            <div class="warning-box">
                <strong>QR Pass Pending:</strong> Your QR pass will be available in your portal once you sign in for the first time.
            </div>
        @endif

        <p>Use the button below to sign in. Keep this password safe — only an administrator can change or reset it for you.</p>

        <div class="btn-container">
            <a href="{{ $loginUrl }}" class="btn">Open Login Page</a>
        </div>

        <div class="warning-box">
            <strong>Security Tip:</strong> This QR code is specific to your account. Do not share it with others as it identifies your attendance records.
        </div>

        <p style="margin-top: 15px; font-size: 13px; color: #7f8c8d;">
            Login URL: <a href="{{ $loginUrl }}" style="color: #3498db;">{{ $loginUrl }}</a>
        </p>
    </div>
@endsection

