
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') | Do.Add</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- Do.Add editorial typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Lora:wght@400;500;600;700&family=Bitter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @php
        $currentUser = auth()->user();
        $userPreferences = $currentUser?->preferences;
        $profileName = $currentUser?->name ?: __('Student');
        $profileEmail = $currentUser?->email ?: __('Personal account');
        $profileInitial = mb_strtoupper(mb_substr($profileName, 0, 1));
    @endphp
</head>
<body data-theme="{{ $userPreferences?->theme ?? 'light' }}"
    data-accent="{{ $userPreferences?->accent_color ?? 'sage' }}">

    <div class="app-shell">

        <!-- Header -->
        <header class="topbar">

            <a href="{{ route('dashboard') }}" class="brand" aria-label="Do.Add — dashboard">
                <span class="brand-copy">
                    <strong>Do.Add</strong>
                    <small>STUDENT LIFE, WELL ARRANGED</small>
                </span>
            </a>

            <div class="topbar-right">

                <span class="workspace-label">
                    <span class="online-dot"></span>
                    {{ __('Your workspace') }}
                </span>

                <details class="notification-menu">
                    <summary class="icon-button notification-trigger"
                        aria-label="{{ __('Open notifications') }} ({{ $headerNotificationUnreadCount ?? 0 }} {{ __('unread') }})"
                        title="{{ __('Notifications') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                            <path d="M10 21h4"/>
                        </svg>
                        @if (($headerNotificationUnreadCount ?? 0) > 0)
                            <span class="notification-count">
                                {{ $headerNotificationUnreadCount > 9 ? '9+' : $headerNotificationUnreadCount }}
                            </span>
                        @endif
                    </summary>

                    <div class="notification-dropdown">
                        <div class="notification-dropdown-header">
                            <div>
                                <strong>{{ __('Notifications') }}</strong>
                                <small>{{ $headerNotificationUnreadCount ?? 0 }} {{ __('unread') }} · {{ __('Upcoming reminders') }}</small>
                            </div>
                            <span class="notification-total">{{ $headerNotificationUnreadCount ?? 0 }}</span>
                        </div>

                        <div class="notification-list">
                            @forelse (($headerNotifications ?? collect()) as $notification)
                                <a href="{{ route('notifications.open', $notification) }}"
                                    class="notification-item notification-item--{{ $notification->type }} {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                                    <span class="notification-item-icon" aria-hidden="true">
                                        @if ($notification->type === 'task')
                                            <svg viewBox="0 0 24 24">
                                                <path d="M9 5H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4"/>
                                                <path d="M9 3h6v4H9zM8 13l2 2 5-5"/>
                                            </svg>
                                        @elseif ($notification->type === 'class')
                                            <svg viewBox="0 0 24 24">
                                                <path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H12v17H5.5A2.5 2.5 0 0 0 3 22z"/>
                                                <path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H12v17h6.5A2.5 2.5 0 0 1 21 22z"/>
                                            </svg>
                                        @else
                                            <svg viewBox="0 0 24 24">
                                                <rect x="3" y="5" width="18" height="16" rx="2"/>
                                                <path d="M16 3v4M8 3v4M3 10h18"/>
                                            </svg>
                                        @endif
                                    </span>

                                    <span class="notification-item-content">
                                        <span class="notification-item-topline">
                                            <small>{{ $notification->type_label }}</small>
                                            @if ($notification->is_overdue)
                                                <span class="notification-overdue">{{ __('Overdue') }}</span>
                                            @elseif (!$notification->read_at)
                                                <span class="notification-unread-label">{{ __('NEW') }}</span>
                                            @endif
                                        </span>
                                        <strong>{{ $notification->title }}</strong>
                                        <span class="notification-item-description">{{ $notification->description }}</span>
                                        <span class="notification-item-meta">
                                            {{ $notification->scheduled_at->timezone('Asia/Jakarta')->translatedFormat('d M · H:i') }}
                                        </span>
                                    </span>
                                    @if (!$notification->read_at)
                                        <span class="notification-unread-dot" aria-label="{{ __('Unread') }}"></span>
                                    @endif
                                </a>
                            @empty
                                <div class="notification-empty">
                                    <span class="notification-empty-icon">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                                            <path d="M10 21h4"/>
                                        </svg>
                                    </span>
                                    <strong>{{ __('No reminders yet') }}</strong>
                                    <span>{{ __('Your upcoming agenda, class schedule, and deadlines will appear here.') }}</span>
                                </div>
                            @endforelse
                        </div>

                        <div class="notification-dropdown-footer notification-dropdown-footer--history">
                            <a href="{{ route('notifications.index') }}">{{ __('Notification history') }}</a>
                            @if (($headerNotificationUnreadCount ?? 0) > 0)
                                <form method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit">{{ __('Mark all read') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </details>

                <span class="profile-divider"></span>

                @if ($currentUser)
                    <details class="profile-menu">
                        <summary class="profile-summary" aria-label="{{ __('Buka menu profil') }}">
                            @if ($currentUser->google_avatar)
                                <img
                                    src="{{ $currentUser->google_avatar }}"
                                    alt="Foto profil {{ $profileName }}"
                                    class="profile-avatar profile-avatar-image"
                                    referrerpolicy="no-referrer"
                                >
                            @else
                                <span class="profile-avatar">{{ $profileInitial }}</span>
                            @endif

                            <span class="profile-text">
                                <strong>{{ $profileName }}</strong>
                                <small>{{ $profileEmail }}</small>
                            </span>

                            <svg class="chevron-icon"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m7 10 5 5 5-5"/>
                            </svg>
                        </summary>

                        <div class="profile-dropdown">
                            <div class="profile-dropdown-heading">
                                @if ($currentUser->google_avatar)
                                    <img
                                        src="{{ $currentUser->google_avatar }}"
                                        alt=""
                                        class="profile-avatar profile-avatar-image"
                                        referrerpolicy="no-referrer"
                                    >
                                @else
                                    <span class="profile-avatar">{{ $profileInitial }}</span>
                                @endif

                                <span class="profile-dropdown-identity">
                                    <strong>{{ $profileName }}</strong>
                                    <small>{{ $profileEmail }}</small>
                                </span>
                            </div>

                            <div class="profile-dropdown-status">
                                <span class="profile-status-dot"></span>
                                {{ $currentUser->google_id ? __('Google account connected') : __('Do.Add account') }}
                            </div>

                            <div class="profile-dropdown-divider"></div>

                            <a href="{{ route('settings.index') }}" class="profile-settings-link">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <circle cx="12" cy="12" r="3" />
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9c.2.6.8 1 1.51 1H21a2 2 0 1 1 0 4h-.09c-.7 0-1.3.4-1.51 1Z" />
                                </svg>
                                <span>{{ __('Settings') }}</span>
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="profile-logout-button">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M10 17l5-5-5-5"/>
                                        <path d="M15 12H3"/>
                                        <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                                    </svg>
                                    <span>{{ __('Log out') }}</span>
                                </button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="profile-summary profile-login-link">
                        <span class="profile-avatar">D</span>
                        <span class="profile-text">
                            <strong>{{ __(__('Student')) }}</strong>
                            <small>{{ __('Sign in to Do.Add') }}</small>
                        </span>
                        <svg class="chevron-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m7 10 5 5 5-5"/>
                        </svg>
                    </a>
                @endif

            </div>
        </header>

        <!-- Horizontal Navbar -->
        @include('components.navbar')

        <!-- Main Content -->
        <main class="page-content">
            @yield('content')
        </main>

        <footer class="app-footer">
            <span>&copy; {{ date('Y') }} Do.Add</span>
            <span>{{ __('Make room for what matters.') }}</span>
        </footer>

    </div>
</body>
</html>