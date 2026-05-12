@extends('layouts.app')

@section('title', 'Student Events')
@section('page_title', 'Events')
@section('page_subtitle', 'Review event schedules and prepare the QR code sent to your email for attendance validation.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <section class="portal-page-lead">
            <div>
                <h1 class="portal-page-lead__title">Upcoming student events</h1>
                <p class="portal-page-lead__text">
                    Review upcoming schedules and keep your emailed QR ready before arriving, especially for events marked as attendance-required.
                </p>
            </div>
            <span class="badge badge-primary portal-page-lead__badge">
                {{ $activeSemester?->name ?? 'Semester-filtered events' }}
            </span>
        </section>

        <x-card title="Filter Events" subtitle="Narrow results by requirement, status, and sort order.">
            <form method="GET" action="{{ route('student.events.index') }}" class="portal-toolbar">
                <div class="portal-toolbar__group">
                    <div class="portal-select-inline" style="min-width: min(100%, 320px);">
                        <label for="q">Search Event</label>
                        <input id="q" name="q" type="text" class="form-input" value="{{ $filters['q'] ?? '' }}" placeholder="Event title, description, or location">
                    </div>
                    <div class="portal-select-inline">
                        <label for="required">Attendance Required</label>
                        <select id="required" name="required" class="form-select">
                            <option value="">All</option>
                            <option value="yes" @selected(($filters['required'] ?? '') === 'yes')>Required only</option>
                            <option value="no" @selected(($filters['required'] ?? '') === 'no')>Optional only</option>
                        </select>
                    </div>
                    <div class="portal-select-inline">
                        <label for="status">Event Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">All</option>
                            <option value="upcoming" @selected(($filters['status'] ?? '') === 'upcoming')>Upcoming</option>
                            <option value="completed" @selected(($filters['status'] ?? '') === 'completed')>Completed</option>
                        </select>
                    </div>
                    <div class="portal-select-inline">
                        <label for="sort">Sort</label>
                        <select id="sort" name="sort" class="form-select">
                            <option value="upcoming" @selected(($filters['sort'] ?? 'upcoming') === 'upcoming')>Upcoming first</option>
                            <option value="latest" @selected(($filters['sort'] ?? '') === 'latest')>Latest first</option>
                            <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest first</option>
                        </select>
                    </div>
                </div>
                <div class="portal-toolbar__group">
                    <x-button type="submit" variant="secondary" size="sm">
                        <i class="fas fa-filter" aria-hidden="true"></i>
                        <span>Apply</span>
                    </x-button>
                    <x-button :href="route('student.events.index')" variant="ghost" size="sm">
                        <i class="fas fa-rotate-left" aria-hidden="true"></i>
                        <span>Reset</span>
                    </x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Event schedule" subtitle="Tap any row to open the event details and attendance notes." padding="flush">
            <table class="portal-responsive-table" aria-label="Student events">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Location</th>
                        <th>Schedule</th>
                        <th>Required</th>
                        <th>Status</th>
                        <th>Open</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr>
                            <td data-label="Event"><strong>{{ $event['event_title'] }}</strong></td>
                            <td data-label="Location">{{ $event['location'] }}</td>
                            <td data-label="Schedule">{{ $event['event_date'] }} {{ $event['event_time'] }}</td>
                            <td data-label="Required">
                                @if ($event['attendance_required'])
                                    <span class="badge badge-warning">Required</span>
                                @else
                                    <span class="badge badge-info">Optional</span>
                                @endif
                            </td>
                            <td data-label="Status">
                                @if ($event['has_attended'])
                                    <span class="badge badge-success">Checked In</span>
                                @else
                                    <span class="badge badge-secondary">Present QR at Event</span>
                                @endif
                            </td>
                            <td data-label="Open">
                                <x-button :href="route('student.events.show', $event['id'])" size="sm" variant="secondary">View</x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="dashboard-table__empty">
                                <h3>No events available</h3>
                                <p>New events will appear once they are published for your account.</p>
                                <div style="margin-top: 0.7rem;">
                                    <x-button :href="route('student.dashboard')" size="sm" variant="secondary">Back to Dashboard</x-button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>

        @if ($events->hasPages())
            <x-card padding="compact">
                <div class="portal-inline-actions" style="justify-content: center;">
                    {{ $events->links() }}
                </div>
            </x-card>
        @endif
    </div>
@endsection
