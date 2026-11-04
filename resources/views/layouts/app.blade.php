
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard') | Zenora</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- Google Fonts - Zenora Vintage Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Lora:wght@400;500;600;700&family=Bitter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

    <div class="app-shell">

        <!-- Header -->
        <header class="topbar">

            <a href="{{ route('dashboard') }}" class="brand">
                <span class="brand-mark">Z</span>

                <span class="brand-copy">
                    <strong>Zenora</strong>
                    <small>STUDENT LIFE HUB</small>
                </span>
            </a>

            <div class="topbar-right">

                <span class="workspace-label">
                    <span class="online-dot"></span>
                    Your workspace
                </span>

                <button class="icon-button" type="button"
                    aria-label="Notifications">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>
                    <span class="notification-dot"></span>
                </button>

                <span class="profile-divider"></span>

                <div class="profile-summary">
                    <span class="profile-avatar">Z</span>

                    <span class="profile-text">
                        <strong>Student</strong>
                        <small>Personal account</small>
                    </span>

                    <svg class="chevron-icon"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m7 10 5 5 5-5"/>
                    </svg>
                </div>

            </div>
        </header>

        <!-- Horizontal Navbar -->
        @include('components.navbar')

        <!-- Main Content -->
        <main class="page-content">
            @yield('content')
        </main>

        <footer class="app-footer">
            <span>&copy; {{ date('Y') }} Zenora</span>
            <span>Made for your student life.</span>
        </footer>

    </div>

</body>
</html>