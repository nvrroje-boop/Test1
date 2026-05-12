@extends('layouts.app')

@section('title', 'Reports')
@section('page_title', 'Reports Overview')
@section('page_subtitle', 'Quickly review report availability, reporting windows, and the headline metrics that matter for SSG operations.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@php
    $isAdminReport = request()->routeIs('admin.*');
@endphp

@section('content')
    <div class="portal-page-stack">
        <section class="portal-page-lead">
            <div>
                <h1 class="portal-page-lead__title">Reports and summaries</h1>
                <p class="portal-page-lead__text">Use this overview as the starting point for attendance summaries, activity tracking, and other system-wide reporting work.</p>
            </div>
        </section>

        <section class="portal-report-grid">
            <x-card title="Available reports" subtitle="Current report sets and the period each one covers." padding="flush">
                <div class="portal-table-wrap">
                    <table class="portal-responsive-table">
                        <thead>
                            <tr>
                                <th>Report</th>
                                <th>Period</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reports as $report)
                                <tr>
                                    <td data-label="Report">
                                        <span class="portal-table-cell-stack__title">{{ $report['name'] }}</span>
                                    </td>
                                    <td data-label="Period">
                                        <span class="portal-table-cell-stack__meta">{{ $report['period'] }}</span>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge badge-{{ $report['status'] === 'Ready' ? 'primary' : 'warning' }}">
                                            {{ $report['status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card title="Key highlights" subtitle="A compact summary of the most important current metrics from across the portal.">
                <div class="portal-highlight-list">
                    @foreach ($highlights as $label => $value)
                        <div class="portal-highlight-list__item">
                            <p class="portal-highlight-list__label">{{ $label }}</p>
                            <p class="portal-highlight-list__value">{{ $value }}</p>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </section>

        <x-card
            :title="'Semester clearance summary - '.$clearanceSummary['label']"
            :subtitle="'Attendance and absence totals based on recorded scans for '.$clearanceSummary['range'].'. Use this table when reviewing clearance requirements.'"
            padding="flush"
        >
            <div class="portal-card__body portal-card__body--compact">
                <span class="badge badge-{{ $clearanceSummary['clearance_mode'] ? 'warning' : 'success' }}">
                    Clearance Mode: {{ $clearanceSummary['clearance_mode'] ? 'Active' : 'Inactive' }}
                </span>
            </div>

            <div class="portal-card__body portal-card__body--compact">
                <form method="GET" action="{{ url()->current() }}" class="portal-toolbar">
                    <div class="portal-toolbar__group">
                        <div class="portal-select-inline" style="min-width: min(100%, 320px); flex: 1;">
                            <label for="clearanceQuery">Search student</label>
                            <input
                                id="clearanceQuery"
                                type="text"
                                name="q"
                                class="form-input"
                                value="{{ $filters['q'] }}"
                                placeholder="Name, student number, or section"
                            >
                        </div>

                        <div class="portal-select-inline">
                            <label for="departmentFilter">Department</label>
                            <select id="departmentFilter" name="department" class="form-input">
                                <option value="">All departments</option>
                                @foreach ($departmentOptions as $option)
                                    <option value="{{ $option }}" @selected($filters['department'] === $option)>
                                        {{ $option }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="portal-select-inline">
                            <label for="statusFilter">Status</label>
                            <select id="statusFilter" name="status" class="form-input">
                                <option value="">All students</option>
                                <option value="with_absences" @selected($filters['status'] === 'with_absences')>With absences</option>
                                <option value="cleared" @selected($filters['status'] === 'cleared')>Cleared</option>
                                <option value="pending_penalty" @selected($filters['status'] === 'pending_penalty')>Penalty pending</option>
                                <option value="completed_penalty" @selected($filters['status'] === 'completed_penalty')>Penalty completed</option>
                                <option value="rejected_penalty" @selected($filters['status'] === 'rejected_penalty')>Penalty rejected</option>
                            </select>
                        </div>

                        <div class="portal-select-inline">
                            <label for="sortFilter">Sort</label>
                            <select id="sortFilter" name="sort" class="form-input">
                                <option value="absences_desc" @selected($filters['sort'] === 'absences_desc')>Absences: highest first</option>
                                <option value="absences_asc" @selected($filters['sort'] === 'absences_asc')>Absences: lowest first</option>
                                <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Name: A to Z</option>
                                <option value="name_desc" @selected($filters['sort'] === 'name_desc')>Name: Z to A</option>
                            </select>
                        </div>
                    </div>
                    <div class="portal-toolbar__group">
                        <x-button type="submit" variant="secondary" size="sm">
                            <i class="fas fa-filter" aria-hidden="true"></i>
                            <span>Apply Filters</span>
                        </x-button>
                        <x-button :href="route($isAdminReport ? 'admin.reports.export.csv' : 'officer.reports.export.csv', request()->query())" variant="ghost" size="sm">
                            <i class="fas fa-file-csv" aria-hidden="true"></i>
                            <span>Export CSV</span>
                        </x-button>
                        <x-button :href="route($isAdminReport ? 'admin.reports.export.xlsx' : 'officer.reports.export.xlsx', request()->query())" variant="ghost" size="sm">
                            <i class="fas fa-file-excel" aria-hidden="true"></i>
                            <span>Export Excel</span>
                        </x-button>
                        <x-button :href="route($isAdminReport ? 'admin.reports.export.pdf' : 'officer.reports.export.pdf', request()->query())" variant="ghost" size="sm" target="_blank">
                            <i class="fas fa-file-pdf" aria-hidden="true"></i>
                            <span>Print/PDF View</span>
                        </x-button>
                        @if ($filters['q'] !== '' || $filters['department'] !== '' || $filters['status'] !== '' || $filters['sort'] !== 'absences_desc')
                            <x-button :href="url()->current()" variant="ghost" size="sm">
                                <i class="fas fa-rotate-left" aria-hidden="true"></i>
                                <span>Reset</span>
                            </x-button>
                        @endif
                    </div>
                </form>

                <div class="portal-stat-grid">
                    <div class="portal-stat-tile portal-stat-tile--info">
                        <p class="portal-stat-tile__label">Students</p>
                        <h2 class="portal-stat-tile__value">{{ $clearanceSummary['student_count'] }}</h2>
                        <p class="portal-helper">Tracked student records in the active semester</p>
                    </div>
                    <div class="portal-stat-tile portal-stat-tile--success">
                        <p class="portal-stat-tile__label">Total Present</p>
                        <h2 class="portal-stat-tile__value">{{ $clearanceSummary['total_present_count'] }}</h2>
                        <p class="portal-helper">Recorded required-event check-ins</p>
                    </div>
                    <div class="portal-stat-tile portal-stat-tile--danger">
                        <p class="portal-stat-tile__label">Total Absences</p>
                        <h2 class="portal-stat-tile__value">{{ $clearanceSummary['total_absence_count'] }}</h2>
                        <p class="portal-helper">Required attendance slots missed</p>
                    </div>
                    <div class="portal-stat-tile portal-stat-tile--warning">
                        <p class="portal-stat-tile__label">Students With Absences</p>
                        <h2 class="portal-stat-tile__value">{{ $clearanceSummary['students_with_absences'] }}</h2>
                        <p class="portal-helper">Review these accounts before clearance signing</p>
                    </div>
                </div>
            </div>

            <div class="portal-table-wrap">
                <table class="portal-responsive-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Department</th>
                            <th>Section</th>
                            <th>Required Events</th>
                            <th>Present</th>
                            <th>Absences</th>
                            <th>Penalty</th>
                            <th>Clearance</th>
                            <th>Penalty Status</th>
                            <th>Proof</th>
                            @if ($isAdminReport)
                                <th>Review</th>
                            @endif
                            <th>Attendance Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($clearanceSummary['rows'] as $row)
                            <tr>
                                <td data-label="Student">
                                    <div class="portal-table-cell-stack">
                                        <p class="portal-table-cell-stack__title">{{ $row['name'] }}</p>
                                        <p class="portal-table-cell-stack__meta">{{ $row['student_number'] }}</p>
                                    </div>
                                </td>
                                <td data-label="Department"><span class="portal-table-cell-stack__meta">{{ $row['department'] }}</span></td>
                                <td data-label="Section"><span class="portal-table-cell-stack__meta">{{ $row['section'] }}</span></td>
                                <td data-label="Required Events">{{ $row['required_events'] }}</td>
                                <td data-label="Present">{{ $row['present_count'] }}</td>
                                <td data-label="Absences">
                                    <span class="badge badge-{{ $row['absence_count'] > 0 ? 'danger' : 'success' }}">
                                        {{ $row['absence_count'] }}
                                    </span>
                                </td>
                                <td data-label="Penalty">
                                    @if ($row['penalty']['description'])
                                        <span>{{ $row['penalty']['description'] }}</span>
                                        @if ($row['penalty']['severity_level'])
                                            <div class="portal-table-cell-stack__meta">{{ ucfirst($row['penalty']['severity_level']) }}</div>
                                        @endif
                                    @else
                                        <span class="portal-table-cell-stack__meta">None</span>
                                    @endif
                                </td>
                                <td data-label="Clearance">
                                    @if (($row['clearance_status'] ?? 'for_review') === 'cleared')
                                        <span class="badge badge-success">Cleared</span>
                                    @elseif (($row['clearance_status'] ?? 'for_review') === 'not_cleared')
                                        <span class="badge badge-danger">Not Cleared</span>
                                    @else
                                        <span class="badge badge-warning">For Review</span>
                                    @endif
                                </td>
                                <td data-label="Penalty Status">
                                    @if (($row['penalty_workflow']['status'] ?? 'not_required') === 'completed')
                                        <span class="badge badge-success">Completed</span>
                                    @elseif (($row['penalty_workflow']['status'] ?? 'not_required') === 'rejected')
                                        <span class="badge badge-warning">Rejected</span>
                                    @elseif (($row['penalty_workflow']['status'] ?? 'not_required') === 'pending')
                                        <span class="badge badge-danger">Pending</span>
                                    @else
                                        <span class="badge badge-info">Not Required</span>
                                    @endif
                                </td>
                                <td data-label="Proof">
                                    @if ($row['penalty_workflow']['proof_url'])
                                        <a href="{{ $row['penalty_workflow']['proof_url'] }}" target="_blank" rel="noopener">View file</a>
                                        @if ($row['penalty_workflow']['proof_submitted_at'])
                                            <div class="portal-table-cell-stack__meta">{{ $row['penalty_workflow']['proof_submitted_at'] }}</div>
                                        @endif
                                    @else
                                        <span class="portal-table-cell-stack__meta">No proof yet</span>
                                    @endif
                                </td>
                                @if ($isAdminReport)
                                    <td data-label="Review">
                                        @if ($row['penalty_workflow']['compliance_id'])
                                            <div class="portal-form-stack">
                                                <form method="POST" action="{{ route('admin.reports.penalty-compliance.review', $row['penalty_workflow']['compliance_id']) }}">
                                                    @csrf
                                                    <input type="hidden" name="status" value="completed">
                                                    <input type="text" name="admin_note" class="form-input" placeholder="Optional note">
                                                    <div style="margin-top: 0.4rem;">
                                                        <x-button type="submit" size="sm">Mark Completed</x-button>
                                                    </div>
                                                </form>
                                                <form method="POST" action="{{ route('admin.reports.penalty-compliance.review', $row['penalty_workflow']['compliance_id']) }}">
                                                    @csrf
                                                    <input type="hidden" name="status" value="rejected">
                                                    <input type="text" name="admin_note" class="form-input" placeholder="Reason for rejection">
                                                    <div style="margin-top: 0.4rem;">
                                                        <x-button type="submit" size="sm" variant="danger">Reject</x-button>
                                                    </div>
                                                </form>
                                                @if ($row['penalty_workflow']['admin_note'])
                                                    <div class="portal-table-cell-stack__meta">Last note: {{ $row['penalty_workflow']['admin_note'] }}</div>
                                                @endif
                                            </div>
                                        @else
                                            <span class="portal-table-cell-stack__meta">Waiting for student upload</span>
                                        @endif
                                    </td>
                                @endif
                                <td data-label="Attendance Rate">{{ $row['attendance_rate'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdminReport ? 12 : 11 }}" class="portal-responsive-table__empty">
                                    <div class="portal-empty">
                                        <div class="portal-empty__icon">
                                            <i class="fas fa-clipboard-list" aria-hidden="true"></i>
                                        </div>
                                        <h3 class="portal-empty__title">No clearance records yet</h3>
                                        <p class="portal-empty__text">Attendance totals will appear here once student accounts and required events are present for the semester.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
