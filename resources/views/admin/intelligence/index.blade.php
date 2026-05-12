@extends('layouts.app')

@section('title', 'System Intelligence')
@section('page_title', 'System Intelligence')
@section('page_subtitle', 'Advanced analytics for attendance risk, engagement, and event effectiveness.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <x-card title="Attendance Trend" subtitle="Monthly attendance activity over recent periods.">
            <div class="portal-stat-grid">
                @forelse ($trend['labels'] as $index => $label)
                    <div class="portal-stat-tile portal-stat-tile--info">
                        <p class="portal-stat-tile__label">{{ $label }}</p>
                        <h2 class="portal-stat-tile__value">{{ $trend['values'][$index] ?? 0 }}</h2>
                    </div>
                @empty
                    <p class="portal-helper">No trend data yet.</p>
                @endforelse
            </div>
        </x-card>

        <x-card title="Absentee Risk Students" subtitle="Students with highest risk based on absence volume and engagement score." padding="flush">
            <div class="portal-table-wrap">
                <table class="portal-responsive-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Student Number</th>
                            <th>Absences</th>
                            <th>Present</th>
                            <th>Engagement Score</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($riskStudents as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['student_number'] }}</td>
                            <td>{{ $row['absence_count'] }}</td>
                            <td>{{ $row['present_count'] }}</td>
                            <td>{{ $row['engagement_score'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="portal-responsive-table__empty">No high-risk students detected.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Department Comparison" subtitle="Attendance participation comparison by department." padding="flush">
            <div class="portal-table-wrap">
                <table class="portal-responsive-table">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Attended Count</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($departments as $row)
                        <tr>
                            <td>{{ $row['department'] }}</td>
                            <td>{{ $row['attended'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="portal-responsive-table__empty">No department analytics available.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Event Effectiveness" subtitle="Effectiveness score based on attended versus eligible students." padding="flush">
            <div class="portal-table-wrap">
                <table class="portal-responsive-table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Eligible</th>
                            <th>Attended</th>
                            <th>Effectiveness Score</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($eventEffectiveness as $row)
                        <tr>
                            <td>{{ $row['event'] }}</td>
                            <td>{{ $row['eligible'] }}</td>
                            <td>{{ $row['attended'] }}</td>
                            <td>{{ $row['effectiveness_score'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="portal-responsive-table__empty">No event effectiveness records yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection

