<nav class="nav-strip" aria-label="Main navigation">
    <div class="main-nav">
        <!-- Dashboard -->
        <a href="{{ route('dashboard') }}"
            class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
            aria-label="Dashboard" title="Dashboard">

            <span class="nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                    <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                    <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                </svg>
            </span>

            <span class="nav-label">Dashboard</span>
        </a>
        <!-- Academic -->
        <a href="{{ route('academic.index') }}"
            class="nav-link {{ request()->routeIs('academic.*') ? 'is-active' : '' }}" 
            aria-label="Academic" title="Academic">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>
                    <path d="M8 7h8M8 11h6"/>
                </svg>
            </span>
            <span class="nav-label">Academic</span>
        </a>

        <!-- Tasks -->
        <a href="{{ route('tasks.index') }}"
            class="nav-link {{ request()->routeIs('tasks.*') ? 'is-active' : '' }}" 
            aria-label="Tasks" title="Tasks">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="4" y="4" width="16" height="17" rx="2"/>
                    <path d="M9 4V2.5h6V4"/>
                    <path d="m8 12 2.5 2.5L16 9"/>
                </svg>
            </span>

            <span class="nav-label">Tasks</span>
        </a>

        <!-- Study Planner -->
        <a href="{{ route('study-planner.index') }}"
            class="nav-link {{ request()->routeIs('study-planner.*') ? 'is-active' : '' }}"
            aria-label="Study Planner" title="Study Planner">

            <span class="nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7v5l3 2"/>
                    <path d="M8 2.8 6.5 4M16 2.8 17.5 4"/>
                </svg>
            </span>

            <span class="nav-label">Study Planner</span>
        </a>

        <!-- Finance -->
        <a href="{{ route('finance.index') }}"
            class="nav-link {{ request()->routeIs('finance.*') ? 'is-active' : '' }}"
            aria-label="Finance" title="Finance">

            <span class="nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M20 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-3"/>
                    <path d="M3 8h17a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-5a4 4 0 0 1 0-8Z"/>
                    <path d="M16 12h.01"/>
                </svg>
            </span>

            <span class="nav-label">Finance</span>
        </a>

        <!-- Calendar -->
        <a href="{{ route('calendar.index') }}#calendar"
            class="nav-link {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}"
            aria-label="Calendar" title="Calendar">

            <span class="nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                    <path d="M16 3v4M8 3v4M3 11h18"/>
                    <path d="m9 15 2 2 4-4"/>
                </svg>
            </span>

            <span class="nav-label">Calendar</span>
        </a>

        <!-- Statistics -->
        <a href="{{ route('statistics.index') }}"
            class="nav-link {{ request()->routeIs('statistics.*') ? 'is-active' : '' }}"
            aria-label="Statistics" title="Statistics">

            <span class="nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 20V10M10 20V4M16 20v-7M22 20V7"/>
                    <path d="M2 20h21"/>
                </svg>
            </span>

            <span class="nav-label">Statistics</span>
        </a>

        <!-- Settings -->
        <a href="{{ route('dashboard') }}#settings"
            class="nav-link" aria-label="Settings" title="Settings">

            <span class="nav-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="14" cy="14" r="3"/>
                    <path d="m19.4 15 .1.1 1.4 1.1-1.5 2.6-1.7-.7a8 8 0 0 1-1.8 1l-.3 1.9h-3l-.3-1.9a8 8 0 0 1-1.8-1l-1.7.7-1.5-2.6 1.5-1.2a8 8 0 0 1 0-2l-1.5-1.2 1.5-2.6 1.7.7a8 8 0 0 1 1.8-1l.3-1.9h3l.3 1.9a8 8 0 0 1 1.8 1l1.7-.7 1.5 2.6-1.5 1.2a8 8 0 0 1 0 2Z"/>
                </svg>
            </span>

            <span class="nav-label">Settings</span>
        </a>

    </div>
</nav>