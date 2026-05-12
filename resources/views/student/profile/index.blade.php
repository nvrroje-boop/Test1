@extends('layouts.app')

@section('title', 'My Profile')
@section('page_title', 'My Profile')
@section('page_subtitle', 'View and update your personal information.')

@push('page-css')
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
<style>
    .student-qr-tools {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.6rem;
    }
</style>
@endpush

@section('content')
    @php
        $routePrefix = request()->routeIs('admin.*')
            ? 'admin'
            : (request()->routeIs('officer.*') ? 'officer' : 'student');
        $isAdmin = $routePrefix === 'admin';
    @endphp

    <div class="portal-detail-stack">
        <section class="portal-detail-grid portal-detail-grid--two">
            <x-card title="Personal Information" subtitle="Update the account details that appear in the portal.">
                <form method="POST" action="{{ route($routePrefix.'.profile.update') }}" class="portal-form-stack" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')

                    <div class="portal-form-grid">
                        <div class="field">
                            <label for="name">Name</label>
                            <input id="name" name="name" type="text" value="{{ old('name', $student->name) }}" required>
                            @error('name')
                                <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $student->email) }}" required>
                            @error('email')
                                <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="phone">Phone</label>
                            <input id="phone" name="phone" type="text" value="{{ old('phone', $student->phone) }}" placeholder="Optional contact number">
                            @error('phone')
                                <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="course">Course</label>
                            <input id="course" name="course" type="text" value="{{ old('course', $student->course) }}" placeholder="Optional course or program">
                            @error('course')
                                <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="profile_photo">Profile Photo (Visual Verification)</label>
                            <div class="photo-upload-wrapper" style="display: flex; align-items: center; gap: 1rem; margin-top: 0.5rem;">
                                <div class="avatar-preview" style="width: 64px; height: 64px; border-radius: 50%; overflow: hidden; background: #f1f5f9; flex-shrink: 0; border: 2px solid #e2e8f0;">
                                    <img src="{{ $student->profile_photo_url }}" alt="Preview" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                                <div style="flex: 1;">
                                    <input id="profile_photo" name="profile_photo" type="file" accept="image/*" class="form-input" style="font-size: 0.85rem; padding: 0.4rem;">
                                    <p class="portal-helper" style="margin-top: 0.25rem;">Used for visual identity at attendance kiosks.</p>
                                </div>
                            </div>
                            @error('profile_photo')
                                <span class="error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="actions">
                        <x-button type="submit">Update Profile</x-button>
                    </div>
                </form>
            </x-card>

            <x-card title="Academic Information" subtitle="Reference-only details linked to your current account record.">
                <div class="portal-kv">
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Student Number</p>
                        <p class="portal-kv__value">{{ $student->student_number }}</p>
                    </div>
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Role</p>
                        <p class="portal-kv__value">{{ $student->role?->display_name ?? $student->role?->role_name ?? 'N/A' }}</p>
                    </div>
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Department</p>
                        <p class="portal-kv__value">{{ $student->department?->department_name ?? 'N/A' }}</p>
                    </div>
                    <div class="portal-kv__row">
                        <p class="portal-kv__label">Section</p>
                        <p class="portal-kv__value">{{ $student->section?->section_name ?? 'N/A' }}</p>
                    </div>
                </div>
            </x-card>
        </section>

        <x-card title="Change Password" subtitle="Passwords must be at least 8 characters and include uppercase, lowercase, and numbers.">
            @if ($routePrefix === 'student')
                {{-- Students cannot change their own password — they must request it from admin --}}
                <div class="portal-note-box">
                    <h2 class="portal-note-box__title">Password changes are managed by admin</h2>
                    <p class="portal-note-box__text">For security, students cannot change their own password. If you have forgotten your password or need it changed, submit a request below and an administrator will send a new password to your registered email address.</p>
                </div>
                <div class="actions" style="margin-top: 1.25rem;">
                    <x-button :href="route('student.password-reset-requests.create')">Request Password Reset</x-button>
                </div>
            @else
                <form method="POST" action="{{ route($routePrefix.'.profile.password') }}" class="portal-form-stack">
                    @csrf

                    <div class="portal-form-grid">
                        <div class="field">
                            <label for="current_password">Current Password</label>
                            <input id="current_password" name="current_password" type="password" required>
                            @error('current_password')
                                <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="password">New Password</label>
                            <input id="password" name="password" type="password" required>
                            @error('password')
                                <span class="error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="password_confirmation">Confirm New Password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required>
                        </div>
                    </div>

                    <div class="actions">
                        <x-button type="submit">Change Password</x-button>
                    </div>
                </form>
            @endif
        </x-card>

        <x-card title="Student QR Identity Pass" subtitle="Your permanent digital identity for all campus attendance events.">
            <div class="portal-form-stack" style="align-items: center; text-align: center;">
                <div class="qr-identity-container" style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); padding: 2rem; border-radius: 24px; border: 1px solid #e2e8f0; position: relative;">
                    @if (!empty($studentQrImage))
                        <div class="qr-wrapper" style="background: white; padding: 1.25rem; border-radius: 18px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); margin-bottom: 1.5rem;">
                            <img id="studentQrImage" src="{{ $studentQrImage }}" alt="Student QR pass" style="max-width: 220px;">
                        </div>
                        
                        <div class="student-qr-tools">
                            <a href="{{ $studentQrImage }}" download="student-qr-pass.png" class="portal-button portal-button--secondary portal-button--sm">
                                <i class="fas fa-download" aria-hidden="true"></i>
                                <span>Download QR</span>
                            </a>
                            <button type="button" class="portal-button portal-button--ghost portal-button--sm" id="studentQrFullscreenBtn">
                                <i class="fas fa-expand" aria-hidden="true"></i>
                                <span>Full Screen</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="qr-security-box" style="margin-top: 2rem; width: 100%; max-width: 600px; text-align: left;">
                    <div class="portal-note-box" style="border-left-color: #3b82f6;">
                        <h2 class="portal-note-box__title" style="color: #1e40af;">Official Digital Identity</h2>
                        <p class="portal-note-box__text">This QR code represents your official student attendance identity. It is <strong>permanent</strong> and remains valid for every event this semester. Do not share screenshots of this QR, as it is linked directly to your student record.</p>
                        <ul style="margin-top: 0.75rem; padding-left: 1.25rem; font-size: 0.9rem; color: #475569;">
                            <li>Scan at any SSG Attendance Kiosk for Time-In/Time-Out.</li>
                            <li>Kiosk officers will visually verify your photo and details.</li>
                            <li>Token rotation is available if you believe your QR was compromised.</li>
                        </ul>
                    </div>

                    <div class="qr-rotation-zone" style="margin-top: 1.5rem; padding: 1.25rem; border: 1px dashed #cbd5e1; border-radius: 12px; background: #f8fafc;">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1.5rem;">
                            <div>
                                <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #1e293b;">Rotate Identity Token</h3>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #64748b;">If you lost your device or shared a screenshot, regenerate your QR to invalidate the old one.</p>
                                @if($student->qr_token_regenerated_at)
                                    <p style="margin: 0.5rem 0 0 0; font-size: 0.75rem; color: #94a3b8; font-style: italic;">Last regenerated: {{ $student->qr_token_regenerated_at->format('M d, Y h:i A') }}</p>
                                @endif
                            </div>
                            <form method="POST" action="{{ route($routePrefix.'.profile.regenerate-qr') }}" onsubmit="return confirm('Are you sure you want to regenerate your QR Pass? The old QR code will immediately stop working and you must download or use the new one.')">
                                @csrf
                                <x-button type="submit" variant="ghost" size="sm" style="color: #dc2626; border-color: rgba(220, 38, 38, 0.2);">Regenerate QR</x-button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </x-card>

        <x-card title="Semester Attendance Summary" subtitle="Your current totals for required attendance this semester.">
            <div class="portal-stat-grid">
                <div class="portal-stat-tile portal-stat-tile--info">
                    <p class="portal-stat-tile__label">{{ $semesterSummary['label'] }}</p>
                    <h2 class="portal-stat-tile__value">{{ $semesterSummary['required_events'] }}</h2>
                    <p class="portal-helper">Required events from {{ $semesterSummary['range'] }}</p>
                </div>
                <div class="portal-stat-tile portal-stat-tile--success">
                    <p class="portal-stat-tile__label">Present</p>
                    <h2 class="portal-stat-tile__value">{{ $semesterSummary['present_count'] }}</h2>
                    <p class="portal-helper">Recorded check-ins</p>
                </div>
                <div class="portal-stat-tile portal-stat-tile--danger">
                    <p class="portal-stat-tile__label">Absences</p>
                    <h2 class="portal-stat-tile__value">{{ $semesterSummary['absence_count'] }}</h2>
                    <p class="portal-helper">Required events you missed</p>
                </div>
                <div class="portal-stat-tile portal-stat-tile--warning">
                    <p class="portal-stat-tile__label">Attendance Rate</p>
                    <h2 class="portal-stat-tile__value">{{ $semesterSummary['attendance_rate'] }}</h2>
                    <p class="portal-helper">Useful for end-of-semester clearance review</p>
                </div>
            </div>
            <div class="portal-inline-actions" style="margin-top: 1rem;">
                @if ($semesterSummary['penalty']['description'])
                    <span class="badge badge-warning">Penalty: {{ $semesterSummary['penalty']['description'] }}</span>
                @endif
                <x-button :href="route('student.attendance.index')" variant="secondary" size="sm">Open Attendance History</x-button>
            </div>
        </x-card>
    </div>
@endsection

@push('page-js')
<script>
    (() => {
        const qrImage = document.getElementById('studentQrImage');
        const fullscreenBtn = document.getElementById('studentQrFullscreenBtn');
        const copyTokenBtn = document.getElementById('copyQrTokenBtn');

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

        copyTokenBtn?.addEventListener('click', async () => {
            const token = copyTokenBtn.dataset.token || '';
            if (!token) return;

            try {
                await navigator.clipboard.writeText(token);
                copyTokenBtn.querySelector('span').textContent = 'Token Copied';
                setTimeout(() => {
                    copyTokenBtn.querySelector('span').textContent = 'Copy Token';
                }, 1400);
            } catch (_) {
                // no-op
            }
        });
    })();
</script>
@endpush
