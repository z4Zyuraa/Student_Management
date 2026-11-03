
@extends('layouts.app')

@section('title', 'Statistics')

@section('content')

<div class="statistics-page">

    <!-- Heading -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">PERFORMANCE & ANALYTICS</span>
            <h1>Your Statistics <span>✦</span></h1>
            <p>Track your academic progress, study habits, and financial activity.</p>
        </div>

        <form method="GET" action="{{ route('statistics.index') }}"
            class="statistics-month-form">

            <label for="statistics-month">Reporting Month</label>

            <input
                type="month"
                id="statistics-month"
                name="month"
                value="{{ $selectedMonth->format('Y-m') }}">

            <button type="submit">Apply</button>
        </form>
    </section>


    <!-- Monthly Overview -->
    <section class="statistics-summary-grid">

        <article class="statistics-summary-card">
            <div class="statistics-card-top">
                <span>Study Time</span>
                <span class="z-stat-icon icon-purple">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>

            <h2>
                {{ intdiv($monthlyStudyMinutes, 60) }}h
                {{ $monthlyStudyMinutes % 60 }}m
            </h2>

            <p>Study time this month</p>
        </article>


        <article class="statistics-summary-card">
            <div class="statistics-card-top">
                <span>Focus Sessions</span>
                <span class="z-stat-icon icon-blue">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>

            <h2>{{ $monthlySessionsCount }}</h2>

            <p>Completed sessions this month</p>
        </article>


        <article class="statistics-summary-card">
            <div class="statistics-card-top">
                <span>Completed Tasks</span>
                <span class="z-stat-icon icon-green">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 2.5 2.5L16 9"/>
                    </svg>
                </span>
            </div>

            <h2>{{ $monthlyCompletedTasks }}</h2>

            <p>Completed during this month</p>
        </article>


        <article class="statistics-summary-card">
            <div class="statistics-card-top">
                <span>Net Cash Flow</span>
                <span class="z-stat-icon icon-orange">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 17l6-6 4 4 8-9"/>
                        <path d="M15 6h6v6"/>
                    </svg>
                </span>
            </div>

            <h2 class="{{ $monthlyNet < 0 ? 'statistics-negative' : '' }}">
                Rp{{ number_format($monthlyNet, 0, ',', '.') }}
            </h2>

            <p>Monthly income minus expenses</p>
        </article>

    </section>


    <!-- Finance Statistics -->
    <section class="z-panel statistics-panel">

        <div class="z-panel-heading">
            <div>
                <h2>Financial Overview</h2>
                <p>
                    Income and expenses for
                    {{ $selectedMonth->format('F Y') }}.
                </p>
            </div>
        </div>


        <div class="statistics-finance-grid">

            <div class="statistics-finance-box">
                <span>Total Income</span>

                <strong class="statistics-income">
                    +Rp{{ number_format($monthlyIncome, 0, ',', '.') }}
                </strong>

                <div class="statistics-mini-track">
                    <div class="statistics-mini-fill finance-income-fill"></div>
                </div>
            </div>


            <div class="statistics-finance-box">
                <span>Total Expenses</span>

                <strong class="statistics-expense">
                    -Rp{{ number_format($monthlyExpense, 0, ',', '.') }}
                </strong>

                <div class="statistics-mini-track">
                    <div class="statistics-mini-fill finance-expense-fill"></div>
                </div>
            </div>

        </div>


        <div class="statistics-category-section">

            <div class="statistics-subheading">
                <h3>Expense Categories</h3>
                <span>{{ $expenseCategories->count() }} categories</span>
            </div>

            @forelse ($expenseCategories as $category)

                <div class="statistics-category-item">

                    <div class="statistics-category-heading">
                        <strong>{{ $category['name'] }}</strong>

                        <span>
                            Rp{{ number_format($category['amount'], 0, ',', '.') }}
                            · {{ $category['percentage'] }}%
                        </span>
                    </div>

                    <div class="progress-track">
                        <div
                            class="progress-fill fill-purple"
                            style="width: {{ $category['percentage'] }}%">
                        </div>
                    </div>

                </div>

            @empty

                <div class="academic-empty compact-empty">
                    <span class="empty-symbol">💸</span>
                    <h3>No expenses recorded</h3>
                    <p>Expenses will appear here once you add transactions.</p>
                </div>

            @endforelse

        </div>

    </section>


    <!-- Study Activity & Task Overview -->
    <section class="statistics-main-grid">

        <!-- Weekly Study Activity -->
        <article class="z-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>Weekly Study Activity</h2>
                    <p>Completed focus sessions over the last seven days.</p>
                </div>
            </div>


            <div class="statistics-chart">

                @foreach ($weeklyStudyData as $day)

                    @php
                        $barHeight = $day['minutes'] > 0
                            ? max(
                                8,
                                ($day['minutes'] / $maxWeeklyMinutes) * 100
                            )
                            : 3;
                    @endphp

                    <div class="statistics-chart-column">

                        <div class="statistics-bar-wrapper">
                            <span class="statistics-bar-value">
                                {{ $day['minutes'] > 0
                                    ? $day['minutes'] . 'm'
                                    : '' }}
                            </span>

                            <div
                                class="statistics-bar"
                                style="height: {{ $barHeight }}%">
                            </div>
                        </div>

                        <span class="statistics-chart-label">
                            {{ $day['label'] }}
                        </span>

                    </div>

                @endforeach

            </div>

            <div class="statistics-chart-footer">
                <span>
                    Total this week:

                    <strong>
                        {{ intdiv($weeklyStudyData->sum('minutes'), 60) }}h
                        {{ $weeklyStudyData->sum('minutes') % 60 }}m
                    </strong>
                </span>
            </div>

        </article>


        <!-- Task Overview -->
        <article class="z-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>Task Overview</h2>
                    <p>Your current task distribution.</p>
                </div>
            </div>


            @php
                $taskStatuses = [
                    [
                        'label' => 'To Do',
                        'key' => 'todo',
                        'class' => 'task-todo-fill',
                        'color' => '#5997ef',
                    ],
                    [
                        'label' => 'In Progress',
                        'key' => 'in_progress',
                        'class' => 'task-progress-fill',
                        'color' => '#efa250',
                    ],
                    [
                        'label' => 'Completed',
                        'key' => 'completed',
                        'class' => 'task-completed-fill',
                        'color' => '#36ae85',
                    ],
                ];
            @endphp


            <div class="statistics-task-content">

                <div class="statistics-task-total">
                    <strong>{{ $taskStatusTotal }}</strong>
                    <span>Total recorded tasks</span>
                </div>


                @foreach ($taskStatuses as $status)

                    @php
                        $count = $statusCounts[$status['key']];

                        $percentage = $taskStatusTotal > 0
                            ? round(($count / $taskStatusTotal) * 100)
                            : 0;
                    @endphp

                    <div class="statistics-task-item">

                        <div class="statistics-category-heading">
                            <span class="statistics-task-label">
                                <i style="background: {{ $status['color'] }}"></i>
                                {{ $status['label'] }}
                            </span>

                            <strong>
                                {{ $count }} · {{ $percentage }}%
                            </strong>
                        </div>

                        <div class="progress-track">
                            <div
                                class="progress-fill {{ $status['class'] }}"
                                style="width: {{ $percentage }}%">
                            </div>
                        </div>

                    </div>

                @endforeach


                <div class="statistics-overdue">
                    <span>Overdue tasks</span>
                    <strong>{{ $totalOverdue }}</strong>
                </div>

                <div class="statistics-created">
                    <span>Tasks created this month</span>
                    <strong>{{ $tasksCreated }}</strong>
                </div>

            </div>

        </article>

    </section>


    <!-- Course Progress -->
    <section class="z-panel statistics-panel">

        <div class="z-panel-heading">
            <div>
                <h2>Learning by Course</h2>

                <p>
                    @if ($activeSemester)
                        {{ $activeSemester->name }}
                        · {{ $activeSemester->academic_year }}
                        · Study time during {{ $selectedMonth->format('F Y') }}
                    @else
                        No active semester selected.
                    @endif
                </p>
            </div>

            <a href="{{ route('study-planner.index') }}"
                class="z-text-link">
                Study Planner
            </a>
        </div>


        @forelse ($courseStudyData as $course)

            <div class="statistics-course-item">

                <div class="statistics-category-heading">

                    <span class="statistics-course-name">
                        <i style="background: {{ $course['color'] }}"></i>
                        {{ $course['name'] }}
                    </span>

                    <strong>
                        {{ intdiv($course['minutes'], 60) }}h
                        {{ $course['minutes'] % 60 }}m
                    </strong>

                </div>

                <div class="statistics-course-track">
                    <div
                        class="statistics-course-fill"
                        style="
                            width: {{ $courseStudyData->sum('minutes') > 0
                                ? ($course['minutes'] / $courseStudyData->sum('minutes')) * 100
                                : 0 }}%;
                            background: {{ $course['color'] }};
                        ">
                    </div>
                </div>

            </div>

        @empty

            <div class="academic-empty compact-empty">
                <span class="empty-symbol">📚</span>
                <h3>No course data available</h3>
                <p>Add courses in Academic to see learning statistics.</p>
            </div>

        @endforelse

    </section>


    <!-- Other Activities -->
    <section class="statistics-bottom-grid">

        <article class="z-panel statistics-panel">
            <div class="z-panel-heading">
                <div>
                    <h2>Calendar Activity</h2>
                    <p>Personal events in {{ $selectedMonth->format('F Y') }}.</p>
                </div>

                <span class="statistics-activity-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M16 3v4M8 3v4M3 11h18"/>
                    </svg>
                </span>
            </div>

            <div class="statistics-calendar-count">
                <strong>{{ $monthlyEventCount }}</strong>
                <span>Personal events recorded this month</span>
            </div>

            <a href="{{ route('calendar.index', [
                'month' => $selectedMonth->format('Y-m')
            ]) }}" class="z-text-link">
                View Calendar →
            </a>
        </article>


        <article class="z-panel statistics-panel">
            <div class="z-panel-heading">
                <div>
                    <h2>Recent Focus Sessions</h2>
                    <p>Latest completed sessions this month.</p>
                </div>
            </div>

            @forelse ($recentSessions as $session)

                <div class="statistics-recent-session">

                    <div>
                        <strong>
                            {{ $session->course?->name ?? 'Personal Study' }}
                        </strong>

                        <small>
                            {{ $session->completed_at->format('d M · H:i') }}
                        </small>
                    </div>

                    <span>{{ $session->duration_minutes }} min</span>

                </div>

            @empty

                <div class="academic-empty compact-empty">
                    <span class="empty-symbol">⏱️</span>
                    <h3>No focus sessions yet</h3>
                    <p>Complete a Pomodoro session to see your history.</p>
                </div>

            @endforelse

        </article>

    </section>

</div>

@endsection