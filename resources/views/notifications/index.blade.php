@extends('layouts.app', ['portal' => auth()->user()?->isAdmin() ? 'admin' : (auth()->user()?->isOfficer() ? 'officer' : 'student')])

@section('title', 'Notifications')
@section('page_title', 'Notifications')
@section('page_subtitle', 'Recent alerts, reminders, and attendance updates for your account.')

@push('page-css')
<link href="{{ asset('css/detail-pages.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="portal-detail-stack">
        <x-card title="Notification Center" subtitle="Unread count: {{ $unreadCount }}">
            <div class="portal-inline-actions" style="margin-bottom: 0.75rem;">
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">
                        <i class="fas fa-check-double" aria-hidden="true"></i>
                        <span>Mark All Read</span>
                    </x-button>
                </form>
            </div>

            <div class="portal-form-stack">
                @forelse ($notifications as $notification)
                    @php $isRead = (bool) ($notification->is_read_computed ?? ($notification->read_at !== null)); @endphp
                    <div class="portal-note-box {{ !$isRead ? 'portal-note-box--accent' : '' }}">
                        <div class="portal-inline-actions" style="justify-content: space-between; align-items: flex-start; width: 100%;">
                            <div>
                                <h2 class="portal-note-box__title">{{ $notification->title }}</h2>
                                <p class="portal-note-box__text">{{ $notification->message }}</p>
                                @if (filled($notification->link))
                                    <p style="margin-top: 0.55rem;">
                                        <a href="{{ $notification->link }}" class="portal-button portal-button--ghost portal-button--sm">Open Related Page</a>
                                    </p>
                                @endif
                            </div>
                            <span class="badge {{ !$isRead ? 'badge-warning' : 'badge-info' }}">
                                {{ !$isRead ? 'Unread' : 'Read' }}
                            </span>
                        </div>
                        <p class="portal-helper" style="margin-top: 0.75rem;">
                            {{ strtoupper($notification->type) }} &bull; {{ $notification->created_at?->diffForHumans() }}
                        </p>
                        <div class="portal-inline-actions" style="margin-top: 0.6rem;">
                            @if (!$isRead)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm">Mark Read</x-button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('notifications.unread', $notification) }}">
                                    @csrf
                                    <x-button type="submit" variant="ghost" size="sm">Mark Unread</x-button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="portal-empty">
                        <p class="portal-empty__title"><strong>No notifications yet</strong></p>
                        <p class="portal-empty__text">System alerts, event reminders, and attendance updates will appear here.</p>
                    </div>
                @endforelse
            </div>
        </x-card>
    </div>
@endsection
