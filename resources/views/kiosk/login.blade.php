@extends('layouts.guest')

@section('title', 'Attendance Kiosk Login | SSG Management System')

@push('page-css')
<style>
    .auth-card {
        border-left: 1px solid rgba(15, 45, 28, 0.14);
    }

    .kiosk-login-panel {
        border: 1px solid rgba(15, 45, 28, 0.2);
        border-radius: 18px;
        padding: 1.1rem;
        background: rgba(255, 255, 255, 0.9);
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.35);
    }

    .kiosk-login-panel .form-label {
        font-weight: 700;
        color: var(--text-primary);
    }

    .kiosk-login-panel .form-input {
        border: 1px solid rgba(15, 45, 28, 0.24);
        background: #fff;
    }

    .kiosk-login-panel .btn.btn-primary {
        border: 1px solid rgba(15, 45, 28, 0.22);
        border-radius: 12px;
        background: var(--ssg-700);
        color: var(--cream);
        position: relative;
        z-index: 20;
        pointer-events: auto;
    }

    .kiosk-login-panel .kiosk-home-link {
        position: relative;
        z-index: 20;
        pointer-events: auto;
        display: inline-block;
    }
</style>
@endpush

@section('content')
    <span class="auth-card-eyebrow">Attendance Kiosk</span>
    <h2>Launch the event attendance system.</h2>
    <p>Admins and SSG officers sign in here to start scanning student attendance using QR codes. Your credentials determine your access level and portal assignment.</p>

    <div class="kiosk-login-panel">
        <div class="auth-meta-bar" aria-label="Access level">
            <span class="auth-meta-pill">Admin Only</span>
            <span class="auth-meta-pill">Officer Only</span>
            <span class="auth-meta-pill">QR Scanning</span>
        </div>

        @if (session('status'))
            <div class="flash-box alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="flash-box alert alert-danger" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form id="kioskLoginForm" method="POST" action="{{ route('kiosk.login.submit') }}">
            @csrf

            <div class="field" style="margin-bottom: 1rem;">
                <label for="email" class="form-label">Email Address</label>
                <input id="email" name="email" type="email" class="form-input" value="{{ old('email') }}" autocomplete="username email" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="name@cpsu.edu.ph" required>
            </div>

            <div class="field" style="margin-bottom: 1.25rem;">
                <label for="password" class="form-label">Password</label>
                <div class="password-field-wrap">
                    <input id="password" name="password" type="password" class="form-input" autocomplete="current-password" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="Enter your password" required>
                    <button
                        type="button"
                        class="password-toggle"
                        id="passwordToggle"
                        aria-controls="password"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        <svg class="icon-show" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M2 12C4.9 7.8 8.2 5.7 12 5.7S19.1 7.8 22 12c-2.9 4.2-6.2 6.3-10 6.3S4.9 16.2 2 12Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="12" cy="12" r="3.2" stroke="currentColor" stroke-width="1.8"/>
                        </svg>
                        <svg class="icon-hide" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M3.98 8.223A10.477 10.477 0 001.934 12c2.292 5.558 7.306 9 12.066 9 1.27 0 2.5-.125 3.681-.437M6.54 6.54a9.967 9.967 0 012.52-1.51m6.88 6.88a3 3 0 11-4.243-4.243m9.464 9.464a9.968 9.968 0 01-2.519 1.51m2.165-10.483a3 3 0 00-4.243-4.243" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M1 1l22 22" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="field" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <input id="remember" name="remember" type="checkbox" class="form-checkbox" value="1">
                <label for="remember" class="form-label" style="margin: 0;">Remember me on this device</label>
            </div>

            <button id="startKioskSessionButton" type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem 1rem; font-weight: 600;">
                Start Kiosk Session
            </button>
        </form>

        <div style="margin-top: 1.5rem; text-align: center; font-size: 0.875rem; color: #666;">
            <p>Not authorized for kiosk access? <a id="returnToHomeLink" href="{{ route('welcome') }}" class="kiosk-home-link" style="color: #0066cc; text-decoration: none;">Return to home</a></p>
        </div>
    </div>

    <script>
        document.getElementById('passwordToggle')?.addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            this.classList.toggle('is-visible', isPassword);
            this.setAttribute('aria-pressed', !isPassword);
            this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });

        const kioskForm = document.getElementById('kioskLoginForm');
        const startKioskSessionButton = document.getElementById('startKioskSessionButton');
        const returnToHomeLink = document.getElementById('returnToHomeLink');

        startKioskSessionButton?.addEventListener('click', function (event) {
            if (!kioskForm) {
                return;
            }

            event.preventDefault();
            this.setAttribute('disabled', 'disabled');
            this.textContent = 'Signing In...';

            if (typeof kioskForm.requestSubmit === 'function') {
                kioskForm.requestSubmit();
            } else {
                kioskForm.submit();
            }
        });

        returnToHomeLink?.addEventListener('click', function (event) {
            event.preventDefault();
            window.location.assign(this.href);
        });
    </script>
@endsection

