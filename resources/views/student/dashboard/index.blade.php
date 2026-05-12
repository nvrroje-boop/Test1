@extends('layouts.app')

@php
    $baseActions = [
        ['label' => 'Browse Events', 'href' => route('student.events.index'), 'variant' => 'accent'],
        ['label' => 'Submit Concern', 'href' => route('student.concerns.create'), 'variant' => 'primary'],
        ['label' => 'View Announcements', 'href' => route('student.announcements.index'), 'variant' => 'ghost'],
        ['label' => 'Open Notifications', 'href' => route('notifications.index'), 'variant' => 'ghost'],
        ['label' => 'Attendance History', 'href' => route('student.attendance.index'), 'variant' => 'ghost'],
        ['label' => 'Update Profile', 'href' => route('student.profile'), 'variant' => 'ghost'],
    ];

    $attendanceRiskTone = ((int) str_replace('%', '', $attendanceRate)) < 75 ? 'danger' : 'success';
@endphp

@section('title', 'Student Dashboard')
@section('page_title', 'Student Dashboard')
@section('page_subtitle', 'Check announcements, upcoming events, attendance readiness, and concern replies in one place.')

@push('page-css')
<link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="dashboard dashboard--student">
        <section class="dashboard__hero dashboard-hero">
            <div class="dashboard-hero__content">
                <span class="dashboard-hero__eyebrow">Student workspace</span>
                <h1 class="dashboard-hero__title">Welcome back, {{ $student['name'] }}</h1>
                <p class="dashboard-hero__description">
                    Track your next required check-ins, unread updates, and profile readiness before upcoming campus activities.
                </p>
                <div class="dashboard-hero__meta">
                    <span class="dashboard-chip">{{ $student['email'] }}</span>
                    <span class="dashboard-chip">{{ $activeSemester?->name ?? $semesterSummary['label'] }}</span>
                    <span class="dashboard-chip">{{ $attendanceRate }} attendance rate</span>
                    <span class="dashboard-chip">{{ $unreadNotificationCount }} unread notifications</span>
                    <span class="dashboard-chip">{{ $semesterSummary['present_count'] }} presents / {{ $semesterSummary['absence_count'] }} absences</span>
                </div>
            </div>

            <div class="dashboard-hero__actions">
                @foreach ($baseActions as $action)
                    <x-button :href="$action['href']" :variant="$action['variant']" class="student-action-btn">{{ $action['label'] }}</x-button>
                @endforeach
            </div>
        </section>

        @if ($nextEventReminder !== null && is_int($nextEventReminder['hours_left']) && $nextEventReminder['hours_left'] >= 0 && $nextEventReminder['hours_left'] <= 48)
            <x-card title="Upcoming Event Reminder" subtitle="Prepare your QR and arrival plan early.">
                <div class="portal-note-box portal-note-box--warning">
                    <h2 class="portal-note-box__title">{{ $nextEventReminder['title'] }}</h2>
                    <p class="portal-note-box__text">
                        Starts in about {{ $nextEventReminder['hours_left'] }} hour(s): {{ $nextEventReminder['schedule'] }}.
                    </p>
                </div>
            </x-card>
        @endif

        <x-card title="Clearance and Penalty Status" subtitle="Attendance obligations are computed from your active semester records.">
            <div class="portal-note-box {{ $clearanceMode ? 'portal-note-box--warning' : 'portal-note-box--success' }}">
                <h2 class="portal-note-box__title">Clearance Mode: {{ $clearanceMode ? 'ACTIVE' : 'INACTIVE' }}</h2>
                <p class="portal-note-box__text">
                    @if ($semesterSummary['penalty']['description'])
                        Required penalty: {{ $semesterSummary['penalty']['description'] }}
                        @if ($semesterSummary['penalty']['severity_level'])
                            ({{ ucfirst($semesterSummary['penalty']['severity_level']) }})
                        @endif
                    @else
                        No attendance penalty assigned for the current semester.
                    @endif
                </p>
                <div class="clearance-status-block" style="margin-top:0.85rem;">
                    @php
                        $clearanceMod = match($clearanceEvaluationStatus) {
                            'cleared'     => 'cleared',
                            'not_cleared' => 'not-cleared',
                            default       => 'review',
                        };
                        $clearanceLabel = match($clearanceEvaluationStatus) {
                            'cleared'     => 'CLEARED',
                            'not_cleared' => 'NOT CLEARED',
                            default       => 'FOR REVIEW',
                        };
                        $clearanceInfo = match($clearanceEvaluationStatus) {
                            'cleared'     => 'No action needed. Your attendance obligations are fulfilled.',
                            'not_cleared' => 'You have unresolved attendance requirements. Review your penalty details above.',
                            default       => 'Your clearance is being evaluated. Check back soon or contact your SSG officer.',
                        };
                    @endphp
                    <span class="clearance-badge clearance-badge--{{ $clearanceMod }}">{{ $clearanceLabel }}</span>
                    <p class="clearance-status-block__info">{{ $clearanceInfo }}</p>
                </div>
            </div>
        </x-card>


        <x-card title="Portal Search" subtitle="Find announcements, events, or your concerns from one input.">
            <form method="GET" action="{{ route('student.dashboard') }}" class="portal-toolbar">
                <div class="portal-toolbar__group">
                    <div class="portal-select-inline" style="min-width: min(100%, 480px);">
                        <label for="dashboardSearch">Search Across Student Portal</label>
                        <input
                            id="dashboardSearch"
                            name="q"
                            type="text"
                            class="form-input"
                            value="{{ $search }}"
                            placeholder="Try: orientation, deadline, concern title..."
                        >
                    </div>
                </div>
                <div class="portal-toolbar__group">
                    <x-button type="submit" variant="secondary" size="sm">
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <span>Search</span>
                    </x-button>
                    @if ($search !== '')
                        <x-button :href="route('student.dashboard')" variant="ghost" size="sm">
                            <i class="fas fa-rotate-left" aria-hidden="true"></i>
                            <span>Clear</span>
                        </x-button>
                    @endif
                </div>
            </form>

            @if ($search !== '')
                <div class="dashboard-list" style="margin-top: 1rem;">
                    @forelse ($searchResults as $item)
                        <article class="dashboard-list__item">
                            <div class="dashboard-list__top">
                                <h3 class="dashboard-list__title">{{ $item['title'] }}</h3>
                                <span class="badge badge-info">{{ $item['type'] }}</span>
                            </div>
                            <p class="dashboard-list__meta">{{ $item['meta'] }}</p>
                            <div>
                                <x-button :href="$item['link']" size="sm" variant="secondary">Open Result</x-button>
                            </div>
                        </article>
                    @empty
                        <div class="dashboard-list__empty">
                            <strong>No results found for "{{ $search }}"</strong>
                            <p class="dashboard-list__note">Try broader keywords or check spelling.</p>
                        </div>
                    @endforelse
                </div>
            @endif
        </x-card>

        <section class="dashboard__metrics dashboard__metrics--student" aria-label="Student metrics">
            <article class="dashboard-metric">
                <div class="dashboard-metric__icon dashboard-metric__icon--green">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5Z" fill="currentColor" /></svg>
                </div>
                <div>
                    <p class="dashboard-metric__label">Signed-in student</p>
                    <h2 class="dashboard-metric__value">{{ $student['name'] }}</h2>
                    <p class="dashboard-metric__caption">Your current account session in the portal.</p>
                </div>
            </article>

            <article class="dashboard-metric">
                <div class="dashboard-metric__icon dashboard-metric__icon--{{ $attendanceRiskTone === 'danger' ? 'amber' : 'green' }}">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 9.2h3V19H5V9.2Zm5.5-4.2h3V19h-3V5Zm5.5 7h3V19h-3v-7Z" fill="currentColor" /></svg>
                </div>
                <div>
                    <p class="dashboard-metric__label">Attendance Rate</p>
                    <h2 class="dashboard-metric__value">{{ $attendanceRate }}</h2>
                    <span class="attendance-pill attendance-pill--{{ $attendanceRiskTone === 'danger' ? 'at-risk' : 'on-track' }}">
                        {{ $attendanceRiskTone === 'danger' ? 'At Risk' : 'On Track' }}
                    </span>
                    <p class="dashboard-metric__caption" style="margin-top:0.4rem;">
                        Your attendance rate this semester. 75% required for clearance.
                    </p>
                </div>
            </article>

            <article class="dashboard-metric">
                <div class="dashboard-metric__icon dashboard-metric__icon--info">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 2h2v2h6V2h2v2h3a2 2 0 0 1 2 2v12a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V6a2 2 0 0 1 2-2h3V2Zm13 8H4v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8Z" fill="currentColor" /></svg>
                </div>
                <div>
                    <p class="dashboard-metric__label">Required event check-ins</p>
                    <h2 class="dashboard-metric__value">{{ $eventsNeedingCheckin }}</h2>
                    <p class="dashboard-metric__caption">Attendance-required events that still need your check-in.</p>
                </div>
            </article>

            <article class="dashboard-metric">
                <div class="dashboard-metric__icon dashboard-metric__icon--green">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2C6.48 2 2 5.94 2 10.8c0 2.78 1.46 5.26 3.74 6.87L5 22l4.33-2.37c.85.12 1.74.17 2.67.17 5.52 0 10-3.94 10-8.8S17.52 2 12 2Z" fill="currentColor" /></svg>
                </div>
                <div>
                    <p class="dashboard-metric__label">Pending concern replies</p>
                    <h2 class="dashboard-metric__value">{{ $pendingConcernsCount }}</h2>
                    <p class="dashboard-metric__caption">Concerns waiting for complete SSG response.</p>
                </div>
            </article>

            <article class="dashboard-metric">
                <div class="dashboard-metric__icon dashboard-metric__icon--info">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 16.17-3.88-3.88L3.7 13.7 9 19l12-12-1.41-1.41L9 16.17Z" fill="currentColor" /></svg>
                </div>
                <div>
                    <p class="dashboard-metric__label">Overall presents</p>
                    <h2 class="dashboard-metric__value">{{ $semesterSummary['present_count'] }}</h2>
                    <p class="dashboard-metric__caption">Recorded required-event attendances this semester.</p>
                </div>
            </article>

            <article class="dashboard-metric">
                <div class="dashboard-metric__icon dashboard-metric__icon--amber">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 5v6h-2V7h2Zm0 10h-2v-2h2v2Z" fill="currentColor" /></svg>
                </div>
                <div>
                    <p class="dashboard-metric__label">Overall absences</p>
                    <h2 class="dashboard-metric__value">{{ $semesterSummary['absence_count'] }}</h2>
                    <p class="dashboard-metric__caption">Required attendance slots not yet completed.</p>
                </div>
            </article>
        </section>

        <section class="dashboard__grid dashboard__grid--two">
            <x-card title="Recommended Next Actions" subtitle="Prioritized based on your current student activity.">
                <div class="dashboard-note">
                    @foreach ($smartActions as $action)
                        <article class="dashboard-note__item">
                            <h3 class="dashboard-note__title">{{ $action['title'] }}</h3>
                            <p class="dashboard-note__text">{{ $action['text'] }}</p>
                            <div style="margin-top: 0.6rem;">
                                <x-button :href="$action['href']" :variant="$action['variant']" size="sm">{{ $action['cta'] }}</x-button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </x-card>

            <x-card title="Profile Readiness" subtitle="Complete records reduce delays during verification and support workflows.">
                <div class="portal-note-box {{ empty($profileMissingFields) ? 'portal-note-box--success' : 'portal-note-box--warning' }}">
                    <h2 class="portal-note-box__title">{{ $profileCompleteness }}% complete</h2>
                    <p class="portal-note-box__text">
                        @if (empty($profileMissingFields))
                            Your student profile is complete.
                        @else
                            Missing fields: {{ implode(', ', $profileMissingFields) }}.
                        @endif
                    </p>
                </div>
                <div style="margin-top: 0.8rem;">
                    <x-button :href="route('student.profile')" variant="secondary" size="sm">Open Profile</x-button>
                </div>
            </x-card>
        </section>

        <section class="dashboard__grid dashboard__grid--two">
            <x-card title="Latest Announcements" subtitle="Newest notices available to your account right now.">
                <div class="dashboard-list">
                    @forelse ($announcements as $announcement)
                        <article class="dashboard-list__item">
                            <div class="dashboard-list__top">
                                <h3 class="dashboard-list__title">{{ $announcement['title'] }}</h3>
                                <span class="badge badge-info">{{ $announcement['status'] }}</span>
                            </div>
                            <p class="dashboard-list__meta">Published {{ $announcement['created_at'] }}</p>
                        </article>
                    @empty
                        <div class="dashboard-list__empty dashboard-list__empty--illustrated">
                            <svg class="dashboard-empty-icon" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                                <path d="M8 14c0-2.2 1.8-4 4-4h24c2.2 0 4 1.8 4 4v20c0 2.2-1.8 4-4 4H12c-2.2 0-4-1.8-4-4V14Z" fill="currentColor" opacity=".1"/>
                                <path d="M12 6a6 6 0 0 0-6 6v24a6 6 0 0 0 6 6h24a6 6 0 0 0 6-6V12a6 6 0 0 0-6-6H12Zm0 3h24a3 3 0 0 1 3 3v24a3 3 0 0 1-3 3H12a3 3 0 0 1-3-3V12a3 3 0 0 1 3-3Z" fill="currentColor"/>
                                <path d="M16 20h16v3H16v-3Zm0 6h10v3H16v-3Z" fill="currentColor"/>
                            </svg>
                            <strong class="dashboard-empty-icon__title">Nothing posted yet</strong>
                            <p class="dashboard-list__note">The SSG hasn't published any announcements for your account.</p>
                            <a href="{{ route('student.announcements.index') }}" class="dashboard-empty-cta">Browse announcements →</a>
                        </div>
                    @endforelse
                </div>
            </x-card>

            <x-card title="Upcoming Events" subtitle="Activities you can prepare for from your phone or desktop.">
                <div class="dashboard-list">
                    @forelse ($upcomingEvents as $event)
                        <article class="dashboard-list__item">
                            <div class="dashboard-list__top">
                                <h3 class="dashboard-list__title">{{ $event['title'] }}</h3>
                                <span class="badge {{ $event['checked_in'] ? 'badge-success' : 'badge-warning' }}">
                                    {{ $event['checked_in'] ? 'Checked In' : 'Prepare QR' }}
                                </span>
                            </div>
                            <p class="dashboard-list__meta">{{ $event['schedule'] }}</p>
                        </article>
                    @empty
                        <div class="dashboard-list__empty dashboard-list__empty--illustrated">
                            <svg class="dashboard-empty-icon" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                                <path d="M10 18c0-2.2 1.8-4 4-4h20c2.2 0 4 1.8 4 4v18c0 2.2-1.8 4-4 4H14c-2.2 0-4-1.8-4-4V18Z" fill="currentColor" opacity=".1"/>
                                <path d="M18 6v4H30V6h3v4h3a4 4 0 0 1 4 4v24a4 4 0 0 1-4 4H10a4 4 0 0 1-4-4V14a4 4 0 0 1 4-4h3V6h5Zm18 12H12v20h24V18Z" fill="currentColor"/>
                                <path d="M20 24h8v3h-8v-3Zm-4 5h16v3H16v-3Z" fill="currentColor"/>
                            </svg>
                            <strong class="dashboard-empty-icon__title">No upcoming events</strong>
                            <p class="dashboard-list__note">Nothing scheduled right now — browse the full list to stay ahead.</p>
                            <a href="{{ route('student.events.index') }}" class="dashboard-empty-cta">Browse the schedule →</a>
                        </div>
                    @endforelse
                </div>
            </x-card>
        </section>
    </div>
@endsection


