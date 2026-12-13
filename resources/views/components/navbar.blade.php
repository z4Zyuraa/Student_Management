{{-- Desktop / laptop navigation: keep the existing horizontal navigation. --}}
<nav class="nav-strip nav-strip--desktop" aria-label="Main navigation">
    <div class="main-nav">
        <a href="{{ route('dashboard') }}"
            class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
            aria-label="{{ __('Dashboard') }}" title="{{ __('Dashboard') }}"
            @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
            </span>
            <span class="nav-label">{{ __('Dashboard') }}</span>
        </a>

        <a href="{{ route('academic.index') }}"
            class="nav-link {{ request()->routeIs('academic.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Academic') }}" title="{{ __('Academic') }}"
            @if (request()->routeIs('academic.*')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M8 7h8M8 11h6"/></svg>
            </span>
            <span class="nav-label">{{ __('Academic') }}</span>
        </a>

        <a href="{{ route('tasks.index') }}"
            class="nav-link {{ request()->routeIs('tasks.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Tasks') }}" title="{{ __('Tasks') }}"
            @if (request()->routeIs('tasks.*')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="17" rx="2"/><path d="M9 4V2.5h6V4"/><path d="m8 12 2.5 2.5L16 9"/></svg>
            </span>
            <span class="nav-label">{{ __('Tasks') }}</span>
        </a>

        <a href="{{ route('study-planner.index') }}"
            class="nav-link {{ request()->routeIs('study-planner.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Study Planner') }}" title="{{ __('Study Planner') }}"
            @if (request()->routeIs('study-planner.*')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2M8 2.8 6.5 4M16 2.8 17.5 4"/></svg>
            </span>
            <span class="nav-label">{{ __('Study Planner') }}</span>
        </a>

        <a href="{{ route('finance.index') }}"
            class="nav-link {{ request()->routeIs('finance.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Finance') }}" title="{{ __('Finance') }}"
            @if (request()->routeIs('finance.*')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M20 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-3"/><path d="M3 8h17a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-5a4 4 0 0 1 0-8Z"/><path d="M16 12h.01"/></svg>
            </span>
            <span class="nav-label">{{ __('Finance') }}</span>
        </a>

        <a href="{{ route('calendar.index') }}#calendar"
            class="nav-link {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Calendar') }}" title="{{ __('Calendar') }}"
            @if (request()->routeIs('calendar.*')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18m-9 4 2 2 4-4"/></svg>
            </span>
            <span class="nav-label">{{ __('Calendar') }}</span>
        </a>

        <a href="{{ route('statistics.index') }}"
            class="nav-link {{ request()->routeIs('statistics.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Statistics') }}" title="{{ __('Statistics') }}"
            @if (request()->routeIs('statistics.*')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20V7M2 20h21"/></svg>
            </span>
            <span class="nav-label">{{ __('Statistics') }}</span>
        </a>

        <a href="{{ route('settings.index') }}"
            class="nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Settings') }}" title="{{ __('Settings') }}"
            @if (request()->routeIs('settings.*')) aria-current="page" @endif>
            <span class="nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="11" cy="18" r="2"/></svg>
            </span>
            <span class="nav-label">{{ __('Settings') }}</span>
        </a>
    </div>
</nav>

{{-- Tablet / phone navigation: five thumb-friendly destinations plus More. --}}
<nav class="mobile-bottom-nav" aria-label="{{ __('Mobile main navigation') }}">
    <div class="mobile-bottom-nav__inner">
        <a href="{{ route('dashboard') }}"
            class="mobile-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
            aria-label="{{ __('Dashboard') }}" title="{{ __('Dashboard') }}"
            @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
            <span>{{ __('Home') }}</span>
        </a>

        <a href="{{ route('academic.index') }}"
            class="mobile-nav-link {{ request()->routeIs('academic.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Academic') }}" title="{{ __('Academic') }}"
            @if (request()->routeIs('academic.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M8 7h8M8 11h6"/></svg>
            <span>{{ __('Academic') }}</span>
        </a>

        <a href="{{ route('tasks.index') }}"
            class="mobile-nav-link {{ request()->routeIs('tasks.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Tasks') }}" title="{{ __('Tasks') }}"
            @if (request()->routeIs('tasks.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="17" rx="2"/><path d="M9 4V2.5h6V4m-7 8 2.5 2.5L16 9"/></svg>
            <span>{{ __('Tasks') }}</span>
        </a>

        <a href="{{ route('calendar.index') }}#calendar"
            class="mobile-nav-link {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}"
            aria-label="{{ __('Calendar') }}" title="{{ __('Calendar') }}"
            @if (request()->routeIs('calendar.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18m-9 4 2 2 4-4"/></svg>
            <span>{{ __('Calendar') }}</span>
        </a>

        <details class="mobile-more-menu {{ request()->routeIs('study-planner.*', 'finance.*', 'statistics.*', 'settings.*', 'notifications.*') ? 'has-active-page' : '' }}">
            <summary class="mobile-nav-link mobile-nav-link--more {{ request()->routeIs('study-planner.*', 'finance.*', 'statistics.*', 'settings.*', 'notifications.*') ? 'is-active' : '' }}"
                aria-label="{{ __('More navigation options') }}" title="{{ __('More') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg>
                <span>{{ __('More') }}</span>
            </summary>

            <div class="mobile-more-sheet" aria-label="{{ __('More pages') }}">
                <div class="mobile-more-sheet__heading">
                    <strong>{{ __('More from Plant3ra') }}</strong>
                    <small>{{ __('Tools for your student life') }}</small>
                </div>

                <a href="{{ route('study-planner.index') }}"
                    class="mobile-more-link {{ request()->routeIs('study-planner.*') ? 'is-active' : '' }}"
                    @if (request()->routeIs('study-planner.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <span>{{ __('Study Planner') }}</span>
                </a>

                <a href="{{ route('finance.index') }}"
                    class="mobile-more-link {{ request()->routeIs('finance.*') ? 'is-active' : '' }}"
                    @if (request()->routeIs('finance.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-3"/><path d="M3 8h17a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-5a4 4 0 0 1 0-8Z"/></svg>
                    <span>{{ __('Finance') }}</span>
                </a>

                <a href="{{ route('statistics.index') }}"
                    class="mobile-more-link {{ request()->routeIs('statistics.*') ? 'is-active' : '' }}"
                    @if (request()->routeIs('statistics.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20V7M2 20h21"/></svg>
                    <span>{{ __('Statistics') }}</span>
                </a>

                <a href="{{ route('notifications.index') }}"
                    class="mobile-more-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}"
                    @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                    <span>{{ __('Notifications') }}</span>
                </a>

                <a href="{{ route('settings.index') }}"
                    class="mobile-more-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}"
                    @if (request()->routeIs('settings.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="11" cy="18" r="2"/></svg>
                    <span>{{ __('Settings') }}</span>
                </a>
            </div>
        </details>
    </div>
</nav>
