@extends('layouts.app')

@section('title', 'Attendance History')
@section('page_title', 'Attendance History')
@section('page_subtitle', 'Review your recorded event check-ins, status, and scan timestamps.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <section class="portal-page-lead">
            <div>
                <h1 class="portal-page-lead__title">My attendance records</h1>
                <p class="portal-page-lead__text">Use the filters below to audit your attendance logs by event, status, and date range.</p>
            </div>
            <span class="badge badge-info portal-page-lead__badge">{{ $semesterSummary['attendance_rate'] }} semester rate</span>
        </section>

        <x-card title="Penalty Compliance Workflow" subtitle="Upload proof for attendance penalties and track admin review status.">
            <div class="portal-note-box {{ $penaltyWorkflow['status'] === 'completed' ? 'portal-note-box--success' : ($penaltyWorkflow['status'] === 'rejected' ? 'portal-note-box--warning' : 'portal-note-box--info') }}">
                <h2 class="portal-note-box__title">
                    Status:
                    @if ($penaltyWorkflow['status'] === 'completed')
                        COMPLETED
                    @elseif ($penaltyWorkflow['status'] === 'rejected')
                        REJECTED
                    @elseif ($penaltyWorkflow['status'] === 'pending' && $penaltyWorkflow['proof_url'])
                        PENDING REVIEW
                    @elseif ($penaltyWorkflow['status'] === 'pending')
                        PENDING SUBMISSION
                    @else
                        NOT REQUIRED
                    @endif
                </h2>
                <p class="portal-note-box__text">
                    @if ($penaltyWorkflow['required'])
                        Required penalty: {{ $penaltyWorkflow['description'] }}
                    @else
                        No penalty is required for your current semester attendance record.
                    @endif
                </p>
                @if ($penaltyWorkflow['proof_submitted_at'])
                    <p class="portal-note-box__text">Last submitted proof: {{ $penaltyWorkflow['proof_submitted_at'] }}</p>
                @endif
                @if ($penaltyWorkflow['admin_note'])
                    <p class="portal-note-box__text">Admin note: {{ $penaltyWorkflow['admin_note'] }}</p>
                @endif
                @if ($penaltyWorkflow['proof_url'])
                    <p class="portal-note-box__text">
                        <a href="{{ $penaltyWorkflow['proof_url'] }}" target="_blank" rel="noopener">View uploaded proof</a>
                    </p>
                @endif
            </div>

            @if ($penaltyWorkflow['required'] && $penaltyWorkflow['status'] !== 'completed')
                <form method="POST" action="{{ route('student.penalty-compliance.submit-proof') }}" enctype="multipart/form-data" class="portal-form-stack" style="margin-top: 0.9rem;">
                    @csrf
                    <div class="field">
                        <label for="proof_file">Upload proof (JPG, PNG, PDF, max 5MB)</label>
                        <input id="proof_file" name="proof_file" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <div class="actions">
                        <x-button type="submit">Submit Proof</x-button>
                    </div>
                </form>
            @endif
        </x-card>

        <x-card title="Filter attendance history" subtitle="Search by event name/location and narrow records quickly.">
            <form method="GET" action="{{ route('student.attendance.index') }}" class="portal-toolbar">
                <div class="portal-toolbar__group">
                    <div class="portal-select-inline" style="min-width: min(100%, 280px);">
                        <label for="q">Search Event</label>
                        <input id="q" name="q" type="text" value="{{ $filters['q'] }}" class="form-input" placeholder="Event name or location">
                    </div>
                    <div class="portal-select-inline">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">All</option>
                            <option value="present" @selected($filters['status'] === 'present')>Present</option>
                            <option value="late" @selected($filters['status'] === 'late')>Late</option>
                            <option value="absent" @selected($filters['status'] === 'absent')>Absent</option>
                        </select>
                    </div>
                    <div class="portal-select-inline">
                        <label for="sort">Sort</label>
                        <select id="sort" name="sort" class="form-select">
                            <option value="latest" @selected($filters['sort'] === 'latest')>Latest</option>
                            <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest</option>
                            <option value="event" @selected($filters['sort'] === 'event')>Event Name</option>
                        </select>
                    </div>
                    <div class="portal-select-inline">
                        <label for="from">From</label>
                        <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="form-input">
                    </div>
                    <div class="portal-select-inline">
                        <label for="to">To</label>
                        <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="form-input">
                    </div>
                </div>
                <div class="portal-toolbar__group">
                    <x-button type="submit" variant="secondary" size="sm">
                        <i class="fas fa-filter" aria-hidden="true"></i>
                        <span>Apply Filters</span>
                    </x-button>
                    <x-button :href="route('student.attendance.index')" variant="ghost" size="sm">
                        <i class="fas fa-rotate-left" aria-hidden="true"></i>
                        <span>Reset</span>
                    </x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Attendance records" subtitle="Each row reflects your recorded attendance status per event." padding="flush">
            <table class="portal-responsive-table" aria-label="Student attendance history">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Schedule</th>
                        <th>Status</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Method</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $row)
                        <tr>
                            <td data-label="Event">
                                <div class="portal-table-cell-stack">
                                    <p class="portal-table-cell-stack__title">{{ $row['event_title'] }}</p>
                                    <p class="portal-table-cell-stack__meta">{{ $row['location'] }}</p>
                                </div>
                            </td>
                            <td data-label="Schedule">
                                <span class="portal-table-cell-stack__meta">{{ $row['event_date'] }}</span>
                            </td>
                            <td data-label="Status">
                                <span class="badge {{ $row['status'] === 'present' ? 'badge-success' : ($row['status'] === 'late' ? 'badge-warning' : 'badge-danger') }}">
                                    {{ ucfirst($row['status']) }}
                                </span>
                            </td>
                            <td data-label="Time In">{{ $row['time_in'] ?? 'N/A' }}</td>
                            <td data-label="Time Out">{{ $row['time_out'] ?? 'N/A' }}</td>
                            <td data-label="Method"><span class="portal-code">{{ strtoupper($row['method']) }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="portal-responsive-table__empty">
                                <div class="portal-empty">
                                    <h3 class="portal-empty__title">No attendance records found</h3>
                                    <p class="portal-empty__text">Your attendance logs will appear here after event check-in records are created.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>

        @if ($history->hasPages())
            <x-card padding="compact">
                <div class="portal-inline-actions" style="justify-content: center;">
                    {{ $history->links() }}
                </div>
            </x-card>
        @endif
    </div>
@endsection
