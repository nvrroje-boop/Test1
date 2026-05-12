@extends('layouts.app')

@section('title', 'Student Announcements')
@section('page_title', 'Announcements')
@section('page_subtitle', 'Read the latest campus notices published for students.')

@push('page-css')
<link href="{{ asset('css/portal-pages.css') }}" rel="stylesheet">
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-page-stack">
        <section class="portal-page-lead">
            <div>
                <h1 class="portal-page-lead__title">Campus announcements</h1>
                <p class="portal-page-lead__text">
                    Stay updated on student-facing notices, deadlines, and official campus reminders published through the SSG portal.
                </p>
            </div>
            <span class="badge badge-info portal-page-lead__badge">Student feed</span>
        </section>

        <x-card title="Filter Announcements" subtitle="Search by keyword and sort by recency.">
            <form method="GET" action="{{ route('student.announcements.index') }}" class="portal-toolbar">
                <div class="portal-toolbar__group">
                    <div class="portal-select-inline" style="min-width: min(100%, 320px);">
                        <label for="q">Search Notice</label>
                        <input id="q" name="q" type="text" class="form-input" value="{{ $filters['q'] ?? '' }}" placeholder="Title, summary, or message">
                    </div>
                    <div class="portal-select-inline">
                        <label for="visibility">Visibility</label>
                        <select id="visibility" name="visibility" class="form-select">
                            <option value="">All</option>
                            <option value="public" @selected(($filters['visibility'] ?? '') === 'public')>Public</option>
                            <option value="private" @selected(($filters['visibility'] ?? '') === 'private')>Private</option>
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
                    <x-button :href="route('student.announcements.index')" variant="ghost" size="sm">
                        <i class="fas fa-rotate-left" aria-hidden="true"></i>
                        <span>Reset</span>
                    </x-button>
                </div>
            </form>
        </x-card>

        <section class="portal-collection" aria-label="Announcement cards">
            @forelse ($announcements as $announcement)
                <x-card class="portal-story-card">
                    <div class="portal-story-card__meta">
                        <h2 class="portal-story-card__title">{{ $announcement['title'] }}</h2>
                        <span class="badge {{ $announcement['priority'] === 'High' ? 'badge-danger' : ($announcement['priority'] === 'New' ? 'badge-warning' : 'badge-secondary') }}">{{ $announcement['priority'] }}</span>
                    </div>

                    <p class="portal-story-card__text">{{ $announcement['description'] }}</p>

                    <div class="portal-story-card__footer">
                        <p class="portal-story-card__hint">{{ $announcement['visibility'] }} notice &bull; {{ $announcement['created_at'] }}</p>
                        <x-button :href="route('student.announcements.show', $announcement['id'])" size="sm">Read More</x-button>
                    </div>
                </x-card>
            @empty
                <x-card class="portal-empty">
                    <div class="portal-empty__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 10v4c0 .55.45 1 1 1h1l2 4h2l-1-4h6l4 2V7l-4 2H5c-.55 0-1 .45-1 1Z" fill="currentColor"/></svg>
                    </div>
                    <p class="portal-empty__title"><strong>No announcements yet</strong></p>
                    <p class="portal-empty__text">Published student notices will appear here once they are available.</p>
                    <div style="margin-top: 0.75rem;">
                        <x-button :href="route('student.dashboard')" size="sm" variant="secondary">Back to Dashboard</x-button>
                    </div>
                </x-card>
            @endforelse
        </section>

        @if ($announcements->hasPages())
            <x-card padding="compact">
                <div class="portal-inline-actions" style="justify-content: center;">
                    {{ $announcements->links() }}
                </div>
            </x-card>
        @endif
    </div>
@endsection
