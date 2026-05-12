@extends('emails.layout')

@section('content')
    @php
        $resolvedTitle = $announcement->title ?? $title ?? 'New Announcement';
        $resolvedBody = $announcement->description
            ?? $announcement->message
            ?? $announcementMessage
            ?? 'Please check the student portal for details.';
        $resolvedAnnouncementUrl = $announcementUrl ?? \App\Support\AppUrl::route('student.announcements.index');
    @endphp

    <div class="greeting">Hello {{ $studentName }},</div>

    <div class="content">
        <p>We have a new announcement for you from the SSG Management System.</p>

        <div class="section-title">{{ $resolvedTitle }}</div>

        <div class="highlight">
            <p>{!! nl2br(e($resolvedBody)) !!}</p>
        </div>

        @if(isset($announcement) && $announcement->created_by_user_id)
            <div class="info-box">
                <strong>Posted by:</strong> {{ $announcement->creator->name ?? 'SSG Office' }}<br>
                <strong>Posted on:</strong> {{ $announcement->created_at->format('F d, Y \a\t h:i A') }}
            </div>
        @endif

        <p>Click the button below to view the full announcement and any additional details.</p>

        <div class="btn-container">
            <a href="{{ $resolvedAnnouncementUrl }}" class="btn">View Announcement</a>
        </div>

        <p style="margin-top: 15px; font-size: 13px; color: #7f8c8d;">
            Announcement URL: <a href="{{ $resolvedAnnouncementUrl }}" style="color: #3498db;">{{ $resolvedAnnouncementUrl }}</a>
        </p>
    </div>

    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ecf0f1;">
        <p style="font-size: 13px; color: #7f8c8d;">
            <strong>Need help?</strong><br>
            <a href="{{ $loginUrl ?? \App\Support\AppUrl::route('login') }}" style="color: #3498db;">Sign in to your portal</a> to view this announcement or contact the SSG Office at
            <a href="mailto:cpsuhinobaan.ssg.office@gmail.com" style="color: #3498db;">cpsuhinobaan.ssg.office@gmail.com</a>
        </p>
    </div>
@endsection
