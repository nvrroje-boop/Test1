@extends('layouts.app')

@section('title', 'Academic Timeline')
@section('page_title', 'Academic Timeline')
@section('page_subtitle', 'Manage semesters, clearance windows, and absence-based penalty rules.')

@push('page-css')
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-detail-grid portal-detail-grid--two">
        <x-card title="Timeline Status" subtitle="The active semester controls attendance scope, reports, and clearance behavior.">
            <div class="portal-form-stack">
                <div class="portal-note-box {{ $clearanceMode ? 'portal-note-box--warning' : 'portal-note-box--success' }}">
                    <h2 class="portal-note-box__title">
                        {{ $activeSemester?->name ?? 'No active semester yet' }}
                    </h2>
                    <p class="portal-note-box__text">
                        @if ($activeSemester)
                            {{ $activeSemester->start_date->format('M d, Y') }} - {{ $activeSemester->end_date->format('M d, Y') }}
                        @else
                            Create a semester and set one as active to control reports and attendance counting.
                        @endif
                    </p>
                    <p class="portal-note-box__text">
                        Clearance mode: <strong>{{ $clearanceMode ? 'ACTIVE' : 'INACTIVE' }}</strong>
                    </p>
                </div>
            </div>
        </x-card>

        <x-card title="Create Semester" subtitle="Define fixed date ranges so event attendance is never mixed across terms.">
            <form method="POST" action="{{ route('admin.academic-timeline.semesters.store') }}" class="portal-form-stack">
                @csrf
                <div class="portal-form-grid">
                    <div class="field">
                        <label for="semester_name">Name</label>
                        <input id="semester_name" name="name" type="text" value="{{ old('name') }}" placeholder="1st Semester 2026" required>
                    </div>
                    <div class="field">
                        <label for="semester_start_date">Start date</label>
                        <input id="semester_start_date" name="start_date" type="date" value="{{ old('start_date') }}" required>
                    </div>
                    <div class="field">
                        <label for="semester_end_date">End date</label>
                        <input id="semester_end_date" name="end_date" type="date" value="{{ old('end_date') }}" required>
                    </div>
                    <div class="field">
                        <label for="semester_active">Set active now</label>
                        <select id="semester_active" name="is_active">
                            <option value="0">No</option>
                            <option value="1">Yes</option>
                        </select>
                    </div>
                </div>
                <div class="actions">
                    <x-button type="submit">Save Semester</x-button>
                </div>
            </form>
        </x-card>
    </div>

    <div class="portal-detail-grid portal-detail-grid--two" style="margin-top: 1rem;">
        <x-card title="Clearance Windows" subtitle="When today is inside a window, attendance-required event creation is locked.">
            <form method="POST" action="{{ route('admin.academic-timeline.clearance-periods.store') }}" class="portal-form-stack">
                @csrf
                <div class="portal-form-grid">
                    <div class="field">
                        <label for="clearance_semester_id">Semester</label>
                        <select id="clearance_semester_id" name="semester_id" required>
                            <option value="">Select semester</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->id }}">{{ $semester->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="clearance_start_date">Start date</label>
                        <input id="clearance_start_date" name="start_date" type="date" required>
                    </div>
                    <div class="field">
                        <label for="clearance_end_date">End date</label>
                        <input id="clearance_end_date" name="end_date" type="date" required>
                    </div>
                </div>
                <div class="actions">
                    <x-button type="submit">Add Clearance Period</x-button>
                </div>
            </form>

            <div class="portal-table-wrap" style="margin-top: 1rem;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Semester</th>
                            <th>Range</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($semesters as $semester)
                            @foreach ($semester->clearancePeriods as $period)
                                <tr>
                                    <td>{{ $semester->name }}</td>
                                    <td>{{ $period->start_date->format('M d, Y') }} - {{ $period->end_date->format('M d, Y') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.academic-timeline.clearance-periods.destroy', $period->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="danger" size="sm">Remove</x-button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="3">No semesters yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Penalty Rules" subtitle="Rules are matched by absence count and can be semester-specific or global.">
            <form method="POST" action="{{ route('admin.academic-timeline.penalty-rules.store') }}" class="portal-form-stack">
                @csrf
                <div class="portal-form-grid">
                    <div class="field">
                        <label for="rule_semester_id">Semester scope</label>
                        <select id="rule_semester_id" name="semester_id">
                            <option value="">Global rule (all semesters)</option>
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->id }}">{{ $semester->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="rule_min_absences">Min absences</label>
                        <input id="rule_min_absences" name="min_absences" type="number" min="1" required>
                    </div>
                    <div class="field">
                        <label for="rule_max_absences">Max absences</label>
                        <input id="rule_max_absences" name="max_absences" type="number" min="1" required>
                    </div>
                    <div class="field">
                        <label for="rule_severity_level">Severity</label>
                        <select id="rule_severity_level" name="severity_level">
                            <option value="">None</option>
                            <option value="minor">Minor</option>
                            <option value="moderate">Moderate</option>
                            <option value="severe">Severe</option>
                        </select>
                    </div>
                    <div class="field field--full">
                        <label for="rule_penalty_description">Penalty description</label>
                        <textarea id="rule_penalty_description" name="penalty_description" rows="3" required></textarea>
                    </div>
                </div>
                <div class="actions">
                    <x-button type="submit">Save Penalty Rule</x-button>
                </div>
            </form>

            <div class="portal-table-wrap" style="margin-top: 1rem;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Scope</th>
                            <th>Range</th>
                            <th>Severity</th>
                            <th>Penalty</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($globalPenaltyRules as $rule)
                            <tr>
                                <td>Global</td>
                                <td>{{ $rule->min_absences }} - {{ $rule->max_absences }}</td>
                                <td>{{ $rule->severity_level ? ucfirst($rule->severity_level) : 'N/A' }}</td>
                                <td>{{ $rule->penalty_description }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.academic-timeline.penalty-rules.destroy', $rule->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm">Remove</x-button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach

                        @foreach ($semesters as $semester)
                            @foreach ($semester->penaltyRules as $rule)
                                <tr>
                                    <td>{{ $semester->name }}</td>
                                    <td>{{ $rule->min_absences }} - {{ $rule->max_absences }}</td>
                                    <td>{{ $rule->severity_level ? ucfirst($rule->severity_level) : 'N/A' }}</td>
                                    <td>{{ $rule->penalty_description }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('admin.academic-timeline.penalty-rules.destroy', $rule->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="danger" size="sm">Remove</x-button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    <x-card title="Semester Records" subtitle="Activate one semester at a time to control all attendance and clearance calculations." style="margin-top: 1rem;">
        <div class="portal-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Date range</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($semesters as $semester)
                        <tr>
                            <td>{{ $semester->name }}</td>
                            <td>{{ $semester->start_date->format('M d, Y') }} - {{ $semester->end_date->format('M d, Y') }}</td>
                            <td>
                                <span class="badge {{ $semester->is_active ? 'badge-success' : 'badge-info' }}">
                                    {{ $semester->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                @if (! $semester->is_active)
                                    <form method="POST" action="{{ route('admin.academic-timeline.semesters.activate', $semester->id) }}" onsubmit="return confirm('Are you sure you want to activate this semester? This will change the scope of attendance records and reports.');">
                                        @csrf
                                        <x-button type="submit" size="sm">Set Active</x-button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">No semester records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
