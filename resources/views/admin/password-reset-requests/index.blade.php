@extends('layouts.app')

@section('title', 'Password Reset Requests')
@section('page_title', 'Password Reset Requests')
@section('page_subtitle', 'Review and process student password reset submissions.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <x-card title="All Requests" subtitle="Pending requests should be processed promptly to restore student access." padding="flush">
            <div style="padding: 1rem; border-bottom: 1px solid rgba(15, 45, 28, 0.1); background: var(--ssg-50);">
                <div style="position: relative; max-width: 400px;">
                    <i class="fas fa-search" style="position: absolute; left: 1.25rem; top: 50%; transform: translateY(-50%); color: #64748b;"></i>
                    <input type="text" id="globalSearch" placeholder="Search requests..." class="form-control" style="width: 100%; padding-left: 2.75rem; height: 44px; border-radius: 999px;">
                </div>
            </div>
            <table class="portal-responsive-table" aria-label="Password reset request list">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $entry)
                        <tr>
                            <td data-label="Student">{{ $entry->user?->name ?? 'Unknown user' }}</td>
                            <td data-label="Reason">{{ \Illuminate\Support\Str::limit($entry->message, 120) }}</td>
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
                            <td data-label="Submitted">{{ $entry->created_at->format('M d, Y h:i A') }}</td>
                            <td data-label="Action">
                                @if (strtolower(trim($entry->status)) === 'pending')
                                    <div class="portal-table-actions">
                                        <form method="POST" action="{{ route('admin.password-reset-requests.approve', $entry) }}" onsubmit="return confirm('Approve this request and issue a new temporary password?');">
                                            @csrf
                                            <x-button type="submit" size="sm">Approve</x-button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.password-reset-requests.reject', $entry) }}" onsubmit="return confirm('Reject this request?');">
                                            @csrf
                                            <input type="hidden" name="admin_note" value="Request rejected by administrator.">
                                            <x-button type="submit" variant="secondary" size="sm">Reject</x-button>
                                        </form>
                                    </div>
                                @else
                                    <span>{{ $entry->reviewer?->name ? 'By '.$entry->reviewer->name : 'Processed' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="portal-responsive-table__empty">
                                <h3>No password reset requests</h3>
                                <p>Student reset requests will appear here when submitted.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
    </div>
@endsection

@push('page-js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('globalSearch');
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const term = this.value.toLowerCase();
            document.querySelectorAll('tbody tr').forEach(row => {
                if (row.querySelector('.portal-responsive-table__empty')) return;
                
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush

