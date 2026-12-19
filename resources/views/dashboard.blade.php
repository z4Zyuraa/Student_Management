
@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

<div class="dashboard-page">

    <!-- Welcome -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">{{ __('YOUR PERSONAL WORKSPACE') }}</span>

            <h1>{{ __('Welcome back') }}, {{ auth()->user()->name }} <span>✦</span></h1>

            <p>
                {{ __('Here\'s what\'s happening with your student life today.') }}
            </p>
        </div>

        <div class="date-pill">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2"/>
                <path d="M16 3v4M8 3v4M3 11h18"/>
            </svg>

            {{ now()->format('D, d M Y') }}
        </div>
    </section>


    <!-- Summary Cards -->
    <section class="z-stat-grid">

        <!-- Balance -->
        <article class="z-stat-card">
            <div class="z-stat-top">
                <span class="z-stat-label">{{ __('Total Balance') }}</span>

                <span class="z-stat-icon icon-purple">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="15" rx="2"/>
                        <path d="M3 9h18M16 14h2"/>
                    </svg>
                </span>
            </div>

            <h2>Rp{{ number_format($balance, 0, ',', '.') }}</h2>

            <div class="z-stat-meta">
                <span class="meta-neutral">{{ __('Personal finance') }}</span>
            </div>
        </article>


        <!-- Active Tasks -->
        <article class="z-stat-card">
            <div class="z-stat-top">
                <span class="z-stat-label">{{ __('Active Tasks') }}</span>

                <span class="z-stat-icon icon-orange">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="4" y="4" width="16" height="17" rx="2"/>
                        <path d="M9 4V2.5h6V4M8 12h8M8 16h5"/>
                    </svg>
                </span>
            </div>

            <h2>{{ $totalActiveTasks }} <small>{{ __('tasks') }}</small></h2>

            <div class="z-stat-meta">
                <span class="meta-warning">{{ __('To Do & In Progress') }}</span>
            </div>
        </article>


        <!-- Active Courses -->
        <article class="z-stat-card">

            <div class="z-stat-top">
                <span class="z-stat-label">{{ __('Study Time') }}</span>

                <span class="z-stat-icon icon-blue">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>

            <h2>
                {{ intdiv((int) $weeklyStudyMinutes, 60) }}h
                {{ (int) $weeklyStudyMinutes % 60 }}m
            </h2>

            <div class="z-stat-meta">
                <span class="meta-neutral">
                    {{ $weeklySessionsCount }} focus sessions this week
                </span>
            </div>

        </article>



        <!-- Completed Tasks -->
        <article class="z-stat-card">
            <div class="z-stat-top">
                <span class="z-stat-label">{{ __('Completed Tasks') }}</span>

                <span class="z-stat-icon icon-green">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 2.5 2.5L16 9"/>
                    </svg>
                </span>
            </div>

            <h2>{{ $totalCompletedTasks }} <small>{{ __('tasks') }}</small></h2>

            <div class="z-stat-meta">
                <span class="meta-success">{{ __('Successfully completed') }}</span>
            </div>
        </article>

    </section>


    <!-- Schedule & Upcoming Tasks -->
    <section class="z-content-grid">

        <!-- Today's Schedule -->
        <article class="z-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ __('Today\'s Schedule') }}</h2>

                    <p>
                        {{ $todayName }}
                        · {{ $activeSemester?->name ?? __('No active semester') }}
                    </p>
                </div>

                <a href="{{ route('academic.index') }}"
                    class="z-text-link">
                    {{ __('View schedule') }}
                </a>
            </div>

            @if ($todayCourses->isNotEmpty())

                <div class="schedule-list">

                    @foreach ($todayCourses as $course)

                        <div class="schedule-item">

                            <span class="schedule-time">
                                {{ $course->start_time
                                    ? substr($course->start_time, 0, 5)
                                    : '--:--' }}
                            </span>

                            <span
                                class="schedule-marker"
                                style="color: {{ $course->color }}">
                            </span>

                            <div class="schedule-details">
                                <h3>{{ $course->name }}</h3>

                                <p>
                                    @if ($course->end_time)
                                        Until {{ substr($course->end_time, 0, 5) }}
                                    @endif

                                    @if ($course->room)
                                        · {{ $course->room }}
                                    @endif
                                </p>
                            </div>

                            <span class="schedule-type">
                                {{ $course->sks }} SKS
                            </span>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="dashboard-empty">
                    <span class="empty-symbol">📅</span>

                    <h3>{{ __('No classes scheduled') }}</h3>

                    <p>
                        {{ __('There are no courses scheduled for today in your active semester.') }}
                    </p>

                </div>

            @endif

        </article>


        <!-- Upcoming Tasks -->
        <article class="z-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ __('Upcoming Tasks') }}</h2>
                    <p>{{ __('Your nearest unfinished deadlines') }}</p>
                </div>

                <a href="{{ route('tasks.index') }}"
                    class="z-text-link">
                    {{ __('View all') }}
                </a>
            </div>

            @if ($upcomingTasks->isNotEmpty())

                <div class="upcoming-list">

                    @foreach ($upcomingTasks as $task)

                        <div class="upcoming-item">

                            <span class="task-check"></span>

                            <div class="upcoming-detail">
                                <h3>{{ $task->title }}</h3>

                                <p>
                                    {{ $task->course?->name ?? __('Personal / Other task') }}
                                </p>
                            </div>

                            @if ($task->deadline->isPast())

                                <span class="deadline-badge deadline-soon">
                                    {{ __('Overdue') }}
                                </span>

                            @elseif ($task->deadline->lessThanOrEqualTo(now()->addDays(2)))

                                <span class="deadline-badge deadline-soon">
                                    {{ $task->deadline->diffForHumans() }}
                                </span>

                            @else

                                <span class="deadline-badge deadline-normal">
                                    {{ $task->deadline->diffForHumans() }}
                                </span>

                            @endif

                        </div>

                    @endforeach

                </div>

                <div class="task-footer">
                    <span class="task-footer-dot"></span>
                    {{ $totalActiveTasks }} unfinished task(s) in total
                </div>

            @else

                <div class="dashboard-empty">
                    <span class="empty-symbol">✓</span>

                    <h3>{{ __('You\'re all caught up!') }}</h3>

                    <p>
                        {{ __('No unfinished tasks with deadlines.') }}
                    </p>
                </div>

            @endif

        </article>

    </section>

    
    <!-- Upcoming Events -->
    <section class="z-panel dashboard-events-panel">

        <div class="z-panel-heading">
            <div>
                <h2>{{ __('Upcoming Events') }}</h2>
                <p>{{ __('Your upcoming activities and important events.') }}</p>
            </div>

            <a href="{{ route('calendar.index') }}"
                class="z-text-link">
                {{ __('View Calendar') }}
            </a>
        </div>


        @if ($upcomingEvents->isNotEmpty())

            <div class="dashboard-event-grid">

                @foreach ($upcomingEvents as $event)

                    <a
                        href="{{ route('calendar.index', [
                            'month' => $event->event_date->format('Y-m'),
                            'date' => $event->event_date->format('Y-m-d'),
                        ]) }}"
                        class="dashboard-event-item"
                        style="--event-color: {{ $event->color }}">

                        <span class="dashboard-event-date">
                            <small>
                                {{ strtoupper($event->event_date->format('M')) }}
                            </small>

                            <strong>
                                {{ $event->event_date->format('d') }}
                            </strong>
                        </span>


                        <span class="dashboard-event-info">

                            <strong>{{ $event->title }}</strong>

                            <small>
                                {{ ucfirst($event->type) }}

                                @if ($event->is_all_day)
                                    · All day
                                @elseif ($event->start_time)
                                    · {{ substr($event->start_time, 0, 5) }}

                                    @if ($event->end_time)
                                        – {{ substr($event->end_time, 0, 5) }}
                                    @endif
                                @else
                                    · Time not set
                                @endif
                            </small>

                            @if ($event->location)
                                <small>{{ $event->location }}</small>
                            @endif

                        </span>

                        <span class="dashboard-event-arrow">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6"/>
                            </svg>
                        </span>

                    </a>

                @endforeach

            </div>

        @else

            <div class="dashboard-empty">
                <span class="empty-symbol">📅</span>

                <h3>{{ __('No upcoming events') }}</h3>

                <p>
                    {{ __('Your personal events and important activities will appear here.') }}
                </p>

                <a href="{{ route('calendar.index') }}"
                    class="z-text-link">
                    {{ __('Add your first event →') }}
                </a>
            </div>

        @endif

    </section>


    <!-- Active Courses & Recent Transactions -->
    <section class="z-content-grid z-bottom-grid">

        <!-- Active Semester Courses -->
        <article class="z-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ __('Active Semester Courses') }}</h2>

                    <p>
                        {{ $activeSemester
                            ? $activeSemester->name . ' · ' . $activeSemester->academic_year
                            : 'No active semester selected' }}
                    </p>
                </div>

                <a href="{{ route('academic.index') }}"
                    class="z-text-link">
                    {{ __('View all') }}
                </a>
            </div>

            @if ($activeCourses->isNotEmpty())

                <div class="course-list">

                    @foreach ($activeCourses->take(5) as $course)

                        <div class="course-item">

                            <span
                                class="course-color"
                                style="background-color: {{ $course->color }}">
                            </span>

                            <div class="course-info">
                                <strong>{{ $course->name }}</strong>

                                <small>
                                    {{ $course->code ?: __('No course code') }}
                                    · {{ $course->sks }} SKS
                                </small>

                                <small>
                                    {{ $course->day_of_week ?? __('Schedule not set') }}

                                    @if ($course->start_time)
                                        · {{ substr($course->start_time, 0, 5) }}
                                    @endif
                                </small>
                            </div>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="dashboard-empty">
                    <span class="empty-symbol">📚</span>

                    <h3>{{ __('No courses available') }}</h3>

                    <p>
                        {{ __('Activate a semester and add your courses to see them here.') }}
                    </p>

                </div>

            @endif

        </article>


        <!-- Recent Transactions -->
        <article class="z-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ __('Recent Transactions') }}</h2>
                    <p>{{ __('Your latest money activity') }}</p>
                </div>

                <a href="{{ route('finance.index') }}"
                    class="z-text-link">
                    {{ __('View all') }}
                </a>
            </div>

            @if ($recentTransactions->isNotEmpty())

                <div class="transaction-list">

                    @foreach ($recentTransactions as $transaction)

                        <div class="transaction-item">

                            <span class="transaction-icon
                                {{ $transaction->type === 'income'
                                    ? 'transaction-income'
                                    : 'transaction-expense' }}">

                                @if ($transaction->type === 'income')

                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 19V5M6 11l6-6 6 6"/>
                                    </svg>

                                @else

                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 5v14M6 13l6 6 6-6"/>
                                    </svg>

                                @endif

                            </span>

                            <div class="transaction-detail">
                                <h3>
                                    {{ $transaction->description ?: $transaction->category }}
                                </h3>

                                <p>
                                    {{ $transaction->category }}
                                    ·
                                    {{ $transaction->transaction_date->format('d M Y') }}
                                </p>
                            </div>

                            <strong class="{{ $transaction->type === 'income'
                                ? 'amount-income'
                                : 'amount-expense' }}">

                                {{ $transaction->type === 'income' ? '+' : '-' }}Rp{{ number_format($transaction->amount, 0, ',', '.') }}

                            </strong>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="dashboard-empty">
                    <span class="empty-symbol">💸</span>

                    <h3>{{ __('No transactions yet') }}</h3>

                    <p>
                        {{ __('Your recent income and expenses will appear here.') }}
                    </p>

                </div>

            @endif

        </article>

    </section>

</div>

@endsection