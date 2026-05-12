@extends('layouts.app')

@section('title', 'Password Reset Request')
@section('page_title', 'Password Reset Request')
@section('page_subtitle', 'Request a manual password reset from an administrator when needed.')

@push('page-css')
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <x-card title="Submit Password Reset Request" subtitle="Use this when you cannot access your account with your current password.">
            <form method="POST" action="{{ route('student.password-reset-requests.store') }}" class="portal-form-stack">
                @csrf

                <div class="field field--full">
                    <label for="message">Reason</label>
                    <textarea id="message" name="message" rows="5" required placeholder="Explain why you need a password reset.">{{ old('message') }}</textarea>
                    @error('message')<span class="error">{{ $message }}</span>@enderror
                </div>

                <div class="actions">
                    <x-button :href="route('student.profile')" variant="secondary">Back to Profile</x-button>
                    <x-button type="submit">Submit Request</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Recent Requests" subtitle="Latest password reset requests submitted from your account.">
            <table class="portal-responsive-table" aria-label="Recent password reset requests">
                <thead>
                    <tr>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Admin Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestRequests as $entry)
                        <tr>
                            <td data-label="Submitted">{{ $entry->created_at->format('M d, Y h:i A') }}</td>
                            <td data-label="Status">
                                @php
                                    $badgeClass = match ($entry->status) {
                                        'pending' => 'badge-warning',
                                        'approved' => 'badge-success',
                                        'rejected' => 'badge-danger',
                                        default => 'badge-info',
                                    };
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ ucfirst($entry->status) }}</span>
                            </td>
                            <td data-label="Admin Note">{{ $entry->admin_note ?: 'No note yet.' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="portal-responsive-table__empty">
                                <h3>No requests submitted yet</h3>
                                <p>Your request history will appear here after your first submission.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
    </div>
@endsection

