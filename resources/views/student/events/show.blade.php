@extends('layouts.app')

@section('title', 'Event Details')
@section('page_title', 'Event Information')
@section('page_subtitle', 'Detailed information about the selected event and your attendance status.')

@push('page-css')
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
<style>
    .student-event-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
    }

    .student-event-actions--sticky {
        display: none;
    }

    .student-qr-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
        justify-content: center;
        margin-top: 0.75rem;
    }

    @media (max-width: 768px) {
        .student-event-actions--sticky {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 120;
            display: flex;
            gap: 0.55rem;
            padding: 0.7rem;
            background: rgba(255, 255, 255, 0.96);
            border-top: 1px solid rgba(15, 45, 28, 0.12);
            backdrop-filter: blur(12px);
        }

        .student-event-actions--sticky .portal-button {
            flex: 1 1 0;
        }

        .portal-detail-stack {
            padding-bottom: 5rem;
        }
    }
</style>
@endpush

@section('content')
    <div class="portal-detail-stack">
        <section class="portal-detail-header">
            <div>
                <h1 class="portal-detail-header__title">{{ $event->event_title }}</h1>
                <p class="portal-detail-header__text">
                    {{ optional($event->event_date)->format('F d, Y') ?? $event->event_date }} at {{ $event->event_time }}
                </p>
            </div>
            <div class="portal-inline-actions student-event-actions">
                <x-button :href="route('student.events.index')" variant="secondary">Back to Events</x-button>
            </div>
        </section>

        <section class="portal-detail-grid portal-detail-grid--two">
            <x-card title="Event Details" subtitle="Schedule, location, and attendance expectations for this activity.">
                <div class="portal-kv">
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Title</p>
                        <p class="portal-kv__value">{{ $event->event_title }}</p>
                    </div>
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Location</p>
                        <p class="portal-kv__value">{{ $event->location }}</p>
                    </div>
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Date</p>
                        <p class="portal-kv__value">{{ optional($event->event_date)->format('F d, Y') ?? $event->event_date }}</p>
                    </div>
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Time</p>
                        <p class="portal-kv__value">{{ $event->event_time }}</p>
                    </div>
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Attendance</p>
                        <p class="portal-kv__value">
                            <span class="badge {{ $event->attendance_required ? 'badge-warning' : 'badge-info' }}">
                                {{ $event->attendance_required ? 'Required' : 'Optional' }}
                            </span>
                        </p>
                    </div>
                </div>
            </x-card>

            <x-card title="Description and Check-In" subtitle="How to prepare before arriving at the event.">
                <div class="portal-form-stack">
                    <div class="portal-note-box">
                        <h2 class="portal-note-box__title">Event Description</h2>
                        <p class="portal-note-box__text">{{ $event->event_description }}</p>
                    </div>

                    @if ($attendanceRecord)
                        <div class="portal-note-box portal-note-box--accent">
                            <h2 class="portal-note-box__title">Attendance Status</h2>
                            <p class="portal-note-box__text">
                                Status: {{ ucfirst($attendanceRecord->status) }}.
                                @if ($attendanceRecord->time_in)
                                    Time-in: {{ $attendanceRecord->time_in->format('M d, Y h:i A') }}.
                                @endif
                                @if ($attendanceRecord->time_out)
                                    Time-out: {{ $attendanceRecord->time_out->format('M d, Y h:i A') }}.
                                @endif
                            </p>
                        </div>
                    @endif

                    <div class="portal-note-box">
                        <h2 class="portal-note-box__title">Attendance Instructions</h2>
                        <p class="portal-note-box__text">Present your event QR code at the kiosk or to an Admin/SSG Officer to record your attendance.</p>
                    </div>

                    @if (!empty($studentQrImage))
                        <div style="max-width: 240px; margin: 0 auto;">
                            <img id="eventStudentQr" src="{{ $studentQrImage }}" alt="Student QR pass" style="border-radius: 18px; background: #fff; padding: 1rem;">
                            <div class="student-qr-actions">
                                <a href="{{ $studentQrImage }}" download="student-qr-pass.png" class="portal-button portal-button--secondary portal-button--sm">
                                    <i class="fas fa-download" aria-hidden="true"></i>
                                    <span>Download QR</span>
                                </a>
                                <button type="button" class="portal-button portal-button--ghost portal-button--sm" id="eventQrFullscreenBtn">
                                    <i class="fas fa-expand" aria-hidden="true"></i>
                                    <span>Full Screen</span>
                                </button>
                            </div>
                        </div>
                    @endif


                </div>
            </x-card>
        </section>

        <div class="student-event-actions--sticky">
            <x-button :href="route('student.events.index')" variant="secondary" size="sm">Back</x-button>
        </div>
    </div>
@endsection

@push('page-js')
<script>
    (() => {
        const fullscreenBtn = document.getElementById('eventQrFullscreenBtn');
        const qrImage = document.getElementById('eventStudentQr');

        fullscreenBtn?.addEventListener('click', async () => {
            if (!qrImage) return;
            try {
                if (qrImage.requestFullscreen) {
                    await qrImage.requestFullscreen();
                }
            } catch (_) {
                // no-op
            }
        });
    })();
</script>
@endpush
