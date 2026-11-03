
@extends('layouts.app')

@section('title', 'Calendar')

@section('content')

<div class="calendar-page">

    <!-- Heading -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">SCHEDULE MANAGEMENT</span>
            <h1>My Calendar <span>✦</span></h1>
            <p>Keep track of your classes, deadlines, and personal events.</p>
        </div>

        <a href="#event-form" class="academic-primary-btn">
            + Add Event
        </a>
    </section>


    <!-- Notifications -->
    @if (session('success'))
        <div class="academic-alert success-alert">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="academic-alert error-alert">
            <strong>Please check your input:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <section class="calendar-workspace">

        <!-- Calendar Main -->
        <article class="z-panel calendar-main-panel">

            <!-- Month Navigation -->
            <div class="calendar-month-header">

                <div>
                    <h2>{{ $currentDate->format('F Y') }}</h2>

                    <p>
                        {{ $activeSemester?->name ?? 'No active semester' }}
                    </p>
                </div>

                <div class="calendar-navigation">

                    <a
                        href="{{ route('calendar.index', ['month' => $currentDate->copy()->subMonth()->format('Y-m')]) }}"
                        class="calendar-nav-button"
                        aria-label="Previous month">
                        &#8249;
                    </a>

                    <a
                        href="{{ route('calendar.index', ['month' => now()->format('Y-m'), 'date' => now()->toDateString()]) }}"
                        class="calendar-today-button">
                        Today
                    </a>

                    <a
                        href="{{ route('calendar.index', ['month' => $currentDate->copy()->addMonth()->format('Y-m')]) }}"
                        class="calendar-nav-button"
                        aria-label="Next month">
                        &#8250;
                    </a>

                </div>

            </div>


            <!-- Calendar Legend -->
            <div class="calendar-legend">

                <span>
                    <i class="legend-dot legend-class"></i>
                    Classes
                </span>

                <span>
                    <i class="legend-dot legend-task"></i>
                    Deadlines
                </span>

                <span>
                    <i class="legend-dot legend-personal"></i>
                    Personal Events
                </span>

            </div>


            <!-- Calendar Grid -->
            @php
                $calendarDays = [];

                $calendarDay = $startDate->copy();

                while ($calendarDay->lte($endDate)) {
                    $calendarDays[] = $calendarDay->copy();
                    $calendarDay->addDay();
                }

                $weekdays = [
                    'Mon', 'Tue', 'Wed',
                    'Thu', 'Fri', 'Sat', 'Sun'
                ];
            @endphp


            <div class="calendar-grid">

                <!-- Weekday Names -->
                @foreach ($weekdays as $weekday)

                    <div class="calendar-weekday">
                        {{ $weekday }}
                    </div>

                @endforeach


                <!-- Calendar Dates -->
                @foreach ($calendarDays as $day)

                    @php
                        $dateKey = $day->toDateString();

                        $dayEvents = $groupedEvents->get(
                            $dateKey,
                            collect()
                        );

                        $isSelected = $day->isSameDay($selectedDate);
                        $isCurrentMonth = $day->month === $currentDate->month;
                    @endphp

                    <a
                        href="{{ route('calendar.index', [
                            'month' => $currentDate->format('Y-m'),
                            'date' => $dateKey
                        ]) }}"
                        class="calendar-day
                            {{ !$isCurrentMonth ? 'outside-month' : '' }}
                            {{ $day->isToday() ? 'today' : '' }}
                            {{ $isSelected ? 'selected-day' : '' }}">

                        <span class="calendar-day-number">
                            {{ $day->day }}
                        </span>


                        <!-- Event Labels -->
                        <div class="calendar-day-events">

                            @foreach ($dayEvents->take(3) as $event)

                                <span
                                    class="calendar-event-chip"
                                    style="--event-color: {{ $event['color'] }}">

                                    {{ $event['title'] }}

                                </span>

                            @endforeach


                            @if ($dayEvents->count() > 3)

                                <span class="calendar-more-events">
                                    +{{ $dayEvents->count() - 3 }} more
                                </span>

                            @endif

                        </div>

                    </a>

                @endforeach

            </div>

        </article>


        <!-- Right Sidebar -->
        <div class="calendar-side-column">

            <!-- Selected Date Events -->
            <article class="z-panel calendar-agenda-panel">

                <div class="z-panel-heading">
                    <div>
                        <h2>{{ $selectedDate->format('d F Y') }}</h2>
                        <p>Daily agenda and activities</p>
                    </div>
                </div>


                @if ($selectedEvents->isNotEmpty())

                    <div class="calendar-agenda-list">

                        @foreach ($selectedEvents as $event)

                            <div class="calendar-agenda-item">

                                <span
                                    class="agenda-marker"
                                    style="background: {{ $event['color'] }}">
                                </span>

                                <div class="agenda-content">

                                    <div class="agenda-title-row">

                                        <strong>{{ $event['title'] }}</strong>

                                        <span class="agenda-type agenda-{{ $event['source'] }}">
                                            {{ $event['source'] === 'course'
                                                ? 'Class'
                                                : ($event['source'] === 'task'
                                                    ? 'Deadline'
                                                    : ucfirst($event['type'])) }}
                                        </span>

                                    </div>


                                    <p>
                                        @if ($event['is_all_day'])
                                            All day
                                        @elseif ($event['start_time'])
                                            {{ substr($event['start_time'], 0, 5) }}

                                            @if ($event['end_time'])
                                                – {{ substr($event['end_time'], 0, 5) }}
                                            @endif
                                        @else
                                            Time not set
                                        @endif
                                    </p>


                                    @if (!empty($event['course']) && $event['source'] === 'task')
                                        <small>{{ $event['course'] }}</small>
                                    @endif


                                    @if ($event['source'] === 'personal')

                                        <form
                                            action="{{ route('calendar.events.destroy', $event['id']) }}"
                                            method="POST"
                                            class="agenda-delete-form">

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                onclick="return confirm('Delete this event?')">
                                                Delete
                                            </button>

                                        </form>

                                    @endif

                                </div>

                            </div>

                        @endforeach

                    </div>

                @else

                    <div class="academic-empty compact-empty">
                        <span class="empty-symbol">📅</span>

                        <h3>No events today</h3>

                        <p>
                            There are no scheduled activities on this date.
                        </p>
                    </div>

                @endif

            </article>


            <!-- Add Personal Event -->
            <article class="z-panel calendar-form-panel"
                id="event-form">

                <div class="z-panel-heading">
                    <div>
                        <h2>Add New Event</h2>
                        <p>Create a personal agenda.</p>
                    </div>

                    <span class="task-form-mark">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                    </span>
                </div>


                <form
                    action="{{ route('calendar.events.store') }}"
                    method="POST"
                    class="calendar-form">

                    @csrf

                    <div class="academic-field">
                        <label for="event-title">Event Title</label>

                        <input
                            type="text"
                            id="event-title"
                            name="title"
                            value="{{ old('title') }}"
                            placeholder="Example: Organization Meeting"
                            required>
                    </div>


                    <div class="academic-field">
                        <label for="event-description">Description</label>

                        <textarea
                            id="event-description"
                            name="description"
                            rows="2"
                            placeholder="Add event details...">{{ old('description') }}</textarea>
                    </div>


                    <div class="academic-field">
                        <label for="event-date">Event Date</label>

                        <input
                            type="date"
                            id="event-date"
                            name="event_date"
                            value="{{ old('event_date', $selectedDate->format('Y-m-d')) }}"
                            required>
                    </div>


                    <div class="academic-field">
                        <label>Event Time</label>

                        <div class="academic-form-row">

                            <input
                                type="time"
                                name="start_time"
                                value="{{ old('start_time') }}"
                                aria-label="Start time">

                            <input
                                type="time"
                                name="end_time"
                                value="{{ old('end_time') }}"
                                aria-label="End time">

                        </div>
                    </div>


                    <label class="academic-checkbox">
                        <input
                            type="checkbox"
                            name="is_all_day"
                            value="1"
                            @checked(old('is_all_day'))>

                        <span>All-day event</span>
                    </label>


                    <div class="academic-field">
                        <label for="event-type">Event Category</label>

                        <select
                            name="type"
                            id="event-type"
                            required>

                            <option value="personal"
                                @selected(old('type', 'personal') === 'personal')>
                                Personal
                            </option>

                            <option value="exam"
                                @selected(old('type') === 'exam')>
                                Exam
                            </option>

                            <option value="organization"
                                @selected(old('type') === 'organization')>
                                Organization
                            </option>

                            <option value="other"
                                @selected(old('type') === 'other')>
                                Other
                            </option>

                        </select>
                    </div>


                    <div class="academic-field">
                        <label for="event-location">Location</label>

                        <input
                            type="text"
                            name="location"
                            id="event-location"
                            value="{{ old('location') }}"
                            placeholder="Optional">
                    </div>


                    <div class="academic-field">
                        <label for="event-color">Event Color</label>

                        <input
                            type="color"
                            class="color-input"
                            name="color"
                            id="event-color"
                            value="{{ old('color', '#786BF6') }}">
                    </div>


                    <button
                        type="submit"
                        class="academic-primary-btn full-btn">
                        + Save Event
                    </button>

                </form>

            </article>

        </div>

    </section>

</div>
@endsection