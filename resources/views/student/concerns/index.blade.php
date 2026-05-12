@extends('layouts.app')

@section('title', 'My Concerns')
@section('page_title', 'My Concerns')
@section('page_subtitle', 'Track submitted concerns and check whether a reply is already available.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <section class="portal-detail-header">
            <div>
                <h1 class="portal-detail-header__title">Submitted concerns</h1>
                <p class="portal-detail-header__text">Review your concern history and open a record to read replies from the SSG team.</p>
            </div>
            <div class="portal-inline-actions">
                <x-button :href="route('student.concerns.create')">Submit New Concern</x-button>
            </div>
        </section>

        <x-card title="Filter Concerns" subtitle="Search your concern history and sort by status or date.">
            <form method="GET" action="{{ route('student.concerns.index') }}" class="portal-toolbar">
                <div class="portal-toolbar__group">
                    <div class="portal-select-inline" style="min-width: min(100%, 320px);">
                        <label for="q">Search Concern</label>
                        <input id="q" name="q" type="text" class="form-input" value="{{ $filters['q'] ?? '' }}" placeholder="Concern title, description, or reply">
                    </div>
                    <div class="portal-select-inline">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">All</option>
                            <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pending</option>
                            <option value="in_review" @selected(($filters['status'] ?? '') === 'in_review')>In Review</option>
                            <option value="resolved" @selected(($filters['status'] ?? '') === 'resolved')>Resolved</option>
                        </select>
                    </div>
                    <div class="portal-select-inline">
                        <label for="sort">Sort</label>
                        <select id="sort" name="sort" class="form-select">
                            <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Latest</option>
                            <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest</option>
                        </select>
                    </div>
                </div>
                <div class="portal-toolbar__group">
                    <x-button type="submit" variant="secondary" size="sm">
                        <i class="fas fa-filter" aria-hidden="true"></i>
                        <span>Apply</span>
                    </x-button>
                    <x-button :href="route('student.concerns.index')" variant="ghost" size="sm">
                        <i class="fas fa-rotate-left" aria-hidden="true"></i>
                        <span>Reset</span>
                    </x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Concern Records" subtitle="Each submission stays visible here together with its latest status." padding="flush">
            <table class="portal-responsive-table" aria-label="Student concerns">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Reply</th>
                        <th>Created</th>
                        <th>Open</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($concerns as $concern)
                        <tr>
                            <td data-label="Title">{{ $concern->title }}</td>
                            <td data-label="Status">
                                <span class="badge {{ $concern->status === 'pending' ? 'badge-warning' : ($concern->status === 'in_review' ? 'badge-secondary' : 'badge-success') }}">
                                    {{ ucfirst(str_replace('_', ' ', $concern->status)) }}
                                </span>
                            </td>
                            <td data-label="Reply">{{ filled($concern->reply_message) ? 'Replied' : 'Awaiting response' }}</td>
                            <td data-label="Created">{{ $concern->created_at->format('M d, Y') }}</td>
                            <td data-label="Open">
                                <x-button :href="route('student.concerns.show', $concern)" size="sm" variant="secondary">View</x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="portal-responsive-table__empty">
                                <h3>No concerns submitted</h3>
                                <p>Once you submit a concern, it will appear here with its current status.</p>
                                <div style="margin-top: 0.7rem;">
                                    <x-button :href="route('student.concerns.create')" size="sm">Submit Concern</x-button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>

        @if ($concerns->hasPages())
            <x-card padding="compact">
                <div class="portal-inline-actions" style="justify-content: center;">
                    {{ $concerns->links() }}
                </div>
            </x-card>
        @endif
    </div>
@endsection
