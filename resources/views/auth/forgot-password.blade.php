@extends('layouts.guest')

@section('title', 'Forgot Password | SSG Management System')

@section('content')
    <span class="auth-card-eyebrow">Password Recovery</span>
    <h2>Request a password reset.</h2>
    <p>Enter your registered email address and briefly explain why you need a reset. An administrator will review your request and send a new password to your email.</p>

    <div class="auth-meta-bar" aria-label="Note">
        <span class="auth-meta-pill">Admin Reviewed</span>
        <span class="auth-meta-pill">Email Delivery</span>
    </div>

    @if (session('success'))
        <div class="flash-box alert alert-info" role="alert">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="flash-box alert alert-danger" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('forgot-password.store') }}">
        @csrf

        <div class="field" style="margin-bottom: 1rem;">
            <label for="email" class="form-label">Registered Email Address</label>
            <input
                id="email"
                name="email"
                type="email"
                class="form-input"
                value="{{ old('email') }}"
                autocomplete="username email"
                inputmode="email"
                autocapitalize="none"
                autocorrect="off"
                spellcheck="false"
                placeholder="name@cpsu.edu.ph"
                required
            >
        </div>

        <div class="field" style="margin-bottom: 1.25rem;">
            <label for="message" class="form-label">Reason for Reset</label>
            <textarea
                id="message"
                name="message"
                class="form-input"
                rows="4"
                placeholder="Briefly explain why you need your password reset (e.g. I forgot my password, I never received my credentials, etc.)"
                required
            >{{ old('message') }}</textarea>
            @error('message')
                <span class="error" style="margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="btn-submit">Submit Request</button>
    </form>

    <div class="auth-support-box">
        <strong>What happens next?</strong>
        <span>An admin will review your request and email a new password to your registered address. This may take some time during non-office hours.</span>
    </div>

    <a href="{{ route('login') }}" class="auth-back-link">&larr; Back to login</a>
@endsection
