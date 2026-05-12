@extends('layouts.app')

@section('title', 'System Settings')
@section('page_title', 'System Settings')
@section('page_subtitle', 'Centralized workflow, attendance, and notification configuration.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <x-card title="Operational Settings" subtitle="Adjust automation behavior and thresholds.">
            <form method="POST" action="{{ route('admin.settings.update') }}" class="portal-form-stack">
                @csrf
                <div class="portal-form-grid portal-form-grid--two">
                    <div>
                        <label for="absenceAlert">Absence Alert Threshold</label>
                        <input id="absenceAlert" class="form-input" type="number" min="1" max="20" name="settings[attendance.threshold.absence_alert]" value="{{ $settings['attendance.threshold.absence_alert'] }}">
                    </div>
                    <div>
                        <label for="qrExpiry">QR Expiration (seconds)</label>
                        <input id="qrExpiry" class="form-input" type="number" min="5" max="300" name="settings[attendance.qr.expiration_seconds]" value="{{ $settings['attendance.qr.expiration_seconds'] }}">
                    </div>
                    <div>
                        <label for="clearanceReviewAbsences">Auto Review Required Absences</label>
                        <input id="clearanceReviewAbsences" class="form-input" type="number" min="0" max="20" name="settings[clearance.auto_review_required_absences]" value="{{ $settings['clearance.auto_review_required_absences'] }}">
                    </div>
                    <div>
                        <label for="eventReminderHours">Event Reminder Lead Time (hours)</label>
                        <input id="eventReminderHours" class="form-input" type="number" min="1" max="168" name="settings[notifications.event_reminder_hours]" value="{{ $settings['notifications.event_reminder_hours'] }}">
                    </div>
                </div>

                <h3 style="margin-top: 1rem;">Notification Rules</h3>
                <div class="portal-table-wrap">
                    <table class="portal-responsive-table">
                        <thead>
                            <tr>
                                <th>Rule</th>
                                <th>Trigger</th>
                                <th>Target</th>
                                <th>Active</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($notificationRules as $rule)
                                <tr>
                                    <td>{{ $rule->name }}</td>
                                    <td>{{ $rule->trigger_type }}</td>
                                    <td>{{ $rule->target_role ?? 'all' }}</td>
                                    <td>
                                        <input type="hidden" name="notification_rules[{{ $rule->id }}][is_active]" value="0">
                                        <input type="checkbox" name="notification_rules[{{ $rule->id }}][is_active]" value="1" @checked($rule->is_active)>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-button type="submit">
                    <i class="fas fa-save" aria-hidden="true"></i>
                    <span>Save Settings</span>
                </x-button>
            </form>
        </x-card>
    </div>
@endsection

