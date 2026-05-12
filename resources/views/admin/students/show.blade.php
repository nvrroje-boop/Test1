@extends('layouts.app')

@section('title', 'Account Details')
@section('page_title', 'Student or Officer Information')
@section('page_subtitle', 'Detailed view of the selected account record.')

@push('page-css')
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-detail-stack">
        <section class="portal-detail-header">
            <div style="display: flex; align-items: center; gap: 1.5rem;">
                <div class="header-avatar-wrapper" style="width: 80px; height: 80px; border-radius: 50%; overflow: hidden; border: 3px solid white; box-shadow: 0 4px 12px rgba(0,0,0,0.1); background: #f1f5f9;">
                    <img src="{{ $student->profile_photo_url }}" alt="{{ $student->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div>
                    <h1 class="portal-detail-header__title" style="margin: 0;">{{ $student->name }}</h1>
                    <p class="portal-detail-header__text">Record ID: {{ $student->id }} • Status: <span class="status-badge status-badge--{{ $student->status === 'active' ? 'success' : 'danger' }}">{{ ucfirst($student->status ?: 'active') }}</span></p>
                </div>
            </div>
            <div class="portal-inline-actions">
                <x-button :href="route('admin.students.index')" variant="secondary">Back to Accounts</x-button>
                <x-button :href="route('admin.students.edit', $student->id)">Edit Account</x-button>
            </div>
        </section>

        <section class="portal-detail-grid portal-detail-grid--two">
            <x-card title="Personal Information" subtitle="Core details used for portal access and identity.">
                <div class="portal-kv">
                    <div class="portal-kv__row"><p class="portal-kv__label">Name</p><p class="portal-kv__value">{{ $student->name }}</p></div>
                    <div class="portal-kv__row"><p class="portal-kv__label">Email</p><p class="portal-kv__value">{{ $student->email }}</p></div>
                    <div class="portal-kv__row"><p class="portal-kv__label">Phone</p><p class="portal-kv__value">{{ $student->phone ?: 'N/A' }}</p></div>
                    <div class="portal-kv__row"><p class="portal-kv__label">Course</p><p class="portal-kv__value">{{ $student->course ?: 'N/A' }}</p></div>
                    <div class="portal-kv__row"><p class="portal-kv__label">Student Number</p><p class="portal-kv__value">{{ $student->student_number }}</p></div>
                    <div class="portal-kv__row"><p class="portal-kv__label">Role</p><p class="portal-kv__value">{{ $student->role?->display_name ?? $student->role?->role_name ?? 'N/A' }}</p></div>
                </div>
            </x-card>

            <x-card title="Academic and Access Information" subtitle="Program placement and admin-only account guidance.">
                <div class="portal-form-stack">
                    <div class="portal-kv">
                        <div class="portal-kv__row"><p class="portal-kv__label">Department</p><p class="portal-kv__value">{{ $student->department?->department_name ?? 'N/A' }}</p></div>
                        <div class="portal-kv__row"><p class="portal-kv__label">Section</p><p class="portal-kv__value">{{ $student->section?->section_name ?? 'N/A' }}</p></div>
                        <div class="portal-kv__row"><p class="portal-kv__label">Created</p><p class="portal-kv__value">{{ $student->created_at->format('M d, Y H:i') }}</p></div>
                    </div>

                    <div class="portal-note-box">
                        <h2 class="portal-note-box__title">Password Policy</h2>
                        <p class="portal-note-box__text">Students can change passwords from profile and request admin reset through the password request queue.</p>
                    </div>

                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <form method="POST" action="{{ route('admin.students.resend-credentials', $student->id) }}" onsubmit="return confirm('Resend credentials to this account? This will generate a new temporary password.');">
                            @csrf
                            <x-button type="submit" variant="secondary" size="sm">Resend Credentials</x-button>
                        </form>
                        
                        <form method="POST" action="{{ route('admin.students.regenerate-qr', $student->id) }}" onsubmit="return confirm('Regenerate QR token? The student\'s current QR pass will stop working immediately.');">
                            @csrf
                            <x-button type="submit" variant="ghost" size="sm" style="color: #dc2626; border-color: rgba(220, 38, 38, 0.1);">Rotate QR Token</x-button>
                        </form>
                    </div>
                </div>
            </x-card>
        </section>

        <section class="portal-detail-grid portal-detail-grid--two">
            <x-card title="Student QR Identity Pass" subtitle="Official QR pass for kiosk attendance scanning.">
                <div class="portal-form-stack" style="align-items: center; text-align: center;">
                    @php
                        $qrCodeService = app(\App\Services\QrCodeService::class);
                        $studentQrImage = $qrCodeService->getStudentIdentityQrImage($student);
                    @endphp
                    <div class="qr-identity-container" style="background: white; padding: 1.5rem; border-radius: 18px; border: 1px solid #e2e8f0; display: inline-block;">
                        <img src="{{ $studentQrImage }}" alt="Student QR pass" style="max-width: 180px;">
                    </div>
                    <div class="qr-token-display" style="margin-top: 1rem; font-family: monospace; font-size: 0.8rem; color: #64748b; background: #f8fafc; padding: 0.5rem 1rem; border-radius: 6px;">
                        Token: {{ Str::limit($student->qr_token, 16) }}...
                    </div>
                </div>
            </x-card>

            <x-card title="System Settings" subtitle="Administrative controls for this specific account.">
                <div class="portal-form-stack">
                    <div class="portal-kv">
                        <div class="portal-kv__row"><p class="portal-kv__label">QR Regenerated</p><p class="portal-kv__value">{{ $student->qr_token_regenerated_at ? $student->qr_token_regenerated_at->format('M d, Y H:i') : 'Never' }}</p></div>
                        <div class="portal-kv__row"><p class="portal-kv__label">Must Change Pwd</p><p class="portal-kv__value">{{ $student->must_change_password ? 'Yes' : 'No' }}</p></div>
                    </div>
                    <div class="portal-note-box" style="border-left-color: #f59e0b;">
                        <h2 class="portal-note-box__title" style="color: #92400e;">Account Security</h2>
                        <p class="portal-note-box__text">Rotating the QR token is recommended if the student reports a lost ID or compromised account.</p>
                    </div>
                </div>
            </x-card>
        </section>

        <x-card title="Semester Attendance Summary" subtitle="Use this running total when reviewing attendance-based clearance requirements.">
            <div class="portal-stat-grid">
                <div class="portal-stat-tile portal-stat-tile--info">
                    <p class="portal-stat-tile__label">{{ $semesterSummary['label'] }}</p>
                    <h2 class="portal-stat-tile__value">{{ $semesterSummary['required_events'] }}</h2>
                    <p class="portal-helper">Required events in range {{ $semesterSummary['range'] }}</p>
                </div>
                <div class="portal-stat-tile portal-stat-tile--success">
                    <p class="portal-stat-tile__label">Present</p>
                    <h2 class="portal-stat-tile__value">{{ $semesterSummary['present_count'] }}</h2>
                    <p class="portal-helper">Recorded QR check-ins</p>
                </div>
                <div class="portal-stat-tile portal-stat-tile--danger">
                    <p class="portal-stat-tile__label">Absences</p>
                    <h2 class="portal-stat-tile__value">{{ $semesterSummary['absence_count'] }}</h2>
                    <p class="portal-helper">Required events without attendance</p>
                </div>
                <div class="portal-stat-tile portal-stat-tile--warning">
                    <p class="portal-stat-tile__label">Attendance Rate</p>
                    <h2 class="portal-stat-tile__value">{{ $semesterSummary['attendance_rate'] }}</h2>
                    <p class="portal-helper">Present versus required events</p>
                </div>
            </div>
        </x-card>
    </div>
@endsection
