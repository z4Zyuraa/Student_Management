@extends('layouts.app')

@section('title', __('Notification History'))

@section('content')
<section class="notification-history-page">
    <div class="page-heading notification-history-heading">
        <div>
            <span class="eyebrow">{{ __('YOUR PERSONAL REMINDERS') }}</span>
            <h1>{{ __('Notification history') }}</h1>
            <p>{{ __('Keep track of your deadlines, classes, and calendar activities.') }}</p>
        </div>
        <div class="notification-history-summary">
            <strong>{{ $unreadCount }}</strong>
            <span>{{ __('unread') }}</span>
        </div>
    </div>

    @if (session('status'))
        <div class="settings-flash" role="status">{{ session('status') }}</div>
    @endif

    <div class="notification-history-toolbar">
        <nav class="notification-history-filters" aria-label="{{ __('Filter notifications') }}">
            <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
                class="{{ $filter === 'all' ? 'is-active' : '' }}">{{ __('All') }}</a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                class="{{ $filter === 'unread' ? 'is-active' : '' }}">{{ __('Unread') }}</a>
            <a href="{{ route('notifications.index', ['filter' => 'read']) }}"
                class="{{ $filter === 'read' ? 'is-active' : '' }}">{{ __('Read') }}</a>
        </nav>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="notification-mark-all-button">{{ __('Mark all as read') }}</button>
            </form>
        @endif
    </div>

    <div class="notification-history-list">
        @forelse ($notifications as $notification)
            <article class="notification-history-card {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                <span class="notification-history-icon notification-history-icon--{{ $notification->type }}" aria-hidden="true">
                    @if ($notification->type === 'task')
                        <svg viewBox="0 0 24 24"><path d="M9 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4"/><path d="M9 3h6v4H9zM8 13l2 2 5-5"/></svg>
                    @elseif ($notification->type === 'class')
                        <svg viewBox="0 0 24 24"><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v17H5.5A2.5 2.5 0 0 0 3 22z"/><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v17h6.5A2.5 2.5 0 0 1 21 22z"/></svg>
                    @else
                        <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                    @endif
                </span>

                <div class="notification-history-copy">
                    <div class="notification-history-topline">
                        <span class="notification-history-type">{{ $notification->type_label }}</span>
                        <span class="notification-history-state {{ $notification->read_at ? 'state-read' : 'state-unread' }}">
                            {{ $notification->read_at ? __('Read') : __('Unread') }}
                        </span>
                    </div>
                    <h2>{{ $notification->title }}</h2>
                    @if ($notification->description)
                        <p>{{ $notification->description }}</p>
                    @endif
                    <div class="notification-history-meta">
                        <span>{{ $notification->scheduled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y · H:i') }}</span>
                        @if ($notification->is_overdue)
                            <span class="notification-overdue">{{ __('Overdue') }}</span>
                        @endif
                        @if (!$notification->is_active)
                            <span class="notification-archived-label">{{ __('Past reminder') }}</span>
                        @endif
                    </div>
                </div>

                <div class="notification-history-actions">
                    <a href="{{ route('notifications.open', $notification) }}" class="notification-open-link">
                        {{ __('Open') }} <span aria-hidden="true">↗</span>
                    </a>
                    @if ($notification->read_at)
                        <form method="POST" action="{{ route('notifications.unread', $notification) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="notification-state-button">{{ __('Mark unread') }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('notifications.read', $notification) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="notification-state-button">{{ __('Mark read') }}</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="notification-history-empty">
                <span class="notification-empty-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                </span>
                <strong>{{ __('No notifications here') }}</strong>
                <span>{{ __('Try another filter or add a task, class schedule, or calendar event.') }}</span>
            </div>
        @endforelse
    </div>

    @if ($notifications->hasPages())
        <div class="notification-history-pagination">
            {{ $notifications->links() }}
        </div>
    @endif
</section>
@endsection
