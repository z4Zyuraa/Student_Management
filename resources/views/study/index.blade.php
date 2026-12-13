@extends('layouts.app')

@section('title', __('Study Planner'))

@section('content')

<div class="study-planner-page">

    <!-- Heading -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">{{ __('LEARNING MANAGEMENT') }}</span>
            <h1>{{ __('Study Planner') }} <span>✦</span></h1>
            <p>{{ __('Build better learning habits and achieve your study goals.') }}</p>
        </div>

        <div class="date-pill">
            {{ $weekStart->translatedFormat('d M') }}
            -
            {{ $weekEnd->translatedFormat('d M Y') }}
        </div>
    </section>


    <!-- Notifications -->
    @if (session('success'))
        <div class="academic-alert success-alert">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="academic-alert error-alert">
            <strong>{{ __('Please check your input:') }}</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <!-- Summary -->
    <section class="z-stat-grid">

        <article class="z-stat-card">
            <div class="z-stat-top">
                <span class="z-stat-label">{{ __('Study Time') }}</span>

                <span class="z-stat-icon icon-purple">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>

            <h2>
                {{ intdiv($weeklyStudyMinutes, 60) }}h
                {{ $weeklyStudyMinutes % 60 }}m
            </h2>

            <div class="z-stat-meta">
                <span class="meta-neutral">{{ __('This week') }}</span>
            </div>
        </article>


        <article class="z-stat-card">
            <div class="z-stat-top">
                <span class="z-stat-label">{{ __('Focus Sessions') }}</span>

                <span class="z-stat-icon icon-blue">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>

            <h2>{{ $weeklySessionsCount }}</h2>

            <div class="z-stat-meta">
                <span class="meta-neutral">{{ __('Completed this week') }}</span>
            </div>
        </article>


        <article class="z-stat-card">
            <div class="z-stat-top">
                <span class="z-stat-label">{{ __('Study Goals') }}</span>

                <span class="z-stat-icon icon-green">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <circle cx="12" cy="12" r="5"/>
                        <circle cx="12" cy="12" r="1"/>
                    </svg>
                </span>
            </div>

            <h2>{{ $goals->count() }}</h2>

            <div class="z-stat-meta">
                <span class="meta-neutral">{{ __('Weekly goals') }}</span>
            </div>
        </article>

    </section>


    <!-- Main Study Workspace -->
    <section class="study-workspace">

        <!-- Pomodoro Timer -->
        <article
            class="z-panel pomodoro-panel"
            data-focus-duration="{{ $preferences->focus_duration_minutes ?? 25 }}"
            data-short-break-duration="{{ $preferences->short_break_minutes ?? 5 }}"
            data-long-break-duration="{{ $preferences->long_break_minutes ?? 15 }}"
            data-focus-save-url="{{ route('settings.study.focus-duration') }}">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ __('Focus Timer') }}</h2>
                    <p>{{ __('Stay focused, one session at a time.') }}</p>
                </div>

                <span class="pomodoro-indicator">
                    <span></span>
                    {{ __('READY TO FOCUS') }}
                </span>
            </div>


            <!-- Timer Modes -->
            <div class="pomodoro-modes">

                <button
                    type="button"
                    class="pomodoro-mode active-mode"
                    data-mode="focus">
                    {{ __('Focus') }}
                </button>

                <button
                    type="button"
                    class="pomodoro-mode"
                    data-mode="short">
                    {{ __('Short Break') }}
                </button>

                <button
                    type="button"
                    class="pomodoro-mode"
                    data-mode="long">
                    {{ __('Long Break') }}
                </button>

            </div>
            <!-- Focus Duration Setting -->
            <div class="focus-duration-setting" id="focus-duration-setting">

                <div class="focus-duration-info">
                    <strong>{{ __('Focus Duration') }}</strong>
                    <small>{{ __('Minimum 25 minutes') }}</small>
                </div>

                <div class="focus-duration-controls">

                    <button type="button" id="focus-duration-minus">
                        −
                    </button>

                    <input
                        type="number"
                        id="focus-duration"
                        value="{{ $preferences->focus_duration_minutes ?? 25 }}"
                        min="25"
                        max="180"
                        step="5">

                    <span>min</span>

                    <button type="button" id="focus-duration-plus">
                        +
                    </button>

                </div>

            </div>
            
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

            <!-- Timer Display -->
            <div class="pomodoro-display">

                <span class="pomodoro-label" id="timer-label">
                    {{ __('FOCUS SESSION') }}
                </span>

                <strong id="timer-display">{{ sprintf('%02d:00', $preferences->focus_duration_minutes ?? 25) }}</strong>

                <p id="timer-status">
                    {{ __('Ready when you are.') }}
                </p>

                <div class="timer-progress-track">
                    <div
                        class="timer-progress-fill"
                        id="timer-progress">
                    </div>
                </div>

            </div>


            <!-- Course Selection -->
            <div class="academic-field timer-course-field">
                <label for="timer-course">{{ __('Study Subject') }}</label>

                <select id="timer-course">

                    <option value="">{{ __('Personal / General Study') }}</option>
                    <option value="">{{ __('Personal / Exam Study') }}</option>

                    @foreach ($courses as $course)

                        <option value="{{ $course->id }}">
                            {{ $course->name }}
                        </option>

                    @endforeach

                </select>
            </div>


            <!-- Timer Controls -->
            <div class="pomodoro-controls">

                <button
                    type="button"
                    class="timer-start-btn"
                    id="timer-start">
                    {{ __('START') }}
                </button>

                <button
                    type="button"
                    class="timer-secondary-btn"
                    id="timer-pause"
                    disabled>
                    {{ __('PAUSE') }}
                </button>

                <button
                    type="button"
                    class="timer-secondary-btn"
                    id="timer-reset">
                    {{ __('RESET') }}
                </button>

            </div>


            <!-- Completed Session Form -->
            <form
                id="completed-session-form"
                action="{{ route('study-planner.sessions.store') }}"
                method="POST"
                class="completed-session-form"
                hidden>

                @csrf

                <input
                    type="hidden"
                    name="course_id"
                    id="completed-course-id">

                <input
                    type="hidden"
                    name="duration_minutes"
                    id="completed-duration"
                    value="25">

                <input
                    type="hidden"
                    name="started_at"
                    id="completed-started-at">

                <div class="academic-field">
                    <label for="session-notes">
                        {{ __('Session Notes (Optional)') }}
                    </label>

                    <input
                        type="text"
                        name="notes"
                        id="session-notes"
                        placeholder="{{ __('What did you learn?') }}">
                </div>

                <button
                    type="submit"
                    class="academic-primary-btn full-btn">
                    {{ __('✓ Save Completed Session') }}
                </button>

            </form>

        </article>


        <!-- Weekly Goals -->
        <article class="z-panel study-goals-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ __('Weekly Study Goals') }}</h2>
                    <p>{{ __('Set your learning targets for this week.') }}</p>
                </div>

                <span class="task-total-badge">
                    {{ $goals->count() }} goals
                </span>
            </div>


            <!-- Add Goal Form -->
            @if ($courses->isNotEmpty())

                <form
                    id="goal-form"
                    action="{{ $editingGoal ? route('study-planner.goals.update', $editingGoal) : route('study-planner.goals.store') }}"
                    method="POST"
                    class="study-goal-form">

                    @csrf
                    @if ($editingGoal)
                        @method('PATCH')
                    @endif

                    <div class="academic-field">
                        <label for="goal-course">{{ __('Select Course') }}</label>

                        <select id="goal-course" name="course_id" required>
                            <option value="">{{ __('Choose a course') }}</option>

                            @foreach ($courses as $course)
                                <option
                                    value="{{ $course->id }}"
                                    @selected((string) old('course_id', $editingGoal?->course_id) === (string) $course->id)>
                                    {{ $course->name }}
                                </option>
                            @endforeach

                        </select>
                    </div>

                    <div class="academic-field">
                        <label for="goal-hours">{{ __('Weekly Target (Hours)') }}</label>

                        <input
                            type="number"
                            name="target_hours"
                            id="goal-hours"
                            min="0.5"
                            max="40"
                            step="0.5"
                            value="{{ old('target_hours', $editingGoal ? number_format($editingGoal->target_minutes / 60, 1, '.', '') : 5) }}"
                            required>
                    </div>

                    <button type="submit" class="academic-primary-btn full-btn">
                        {{ $editingGoal ? __('Update Weekly Goal') : __('+ Save Weekly Goal') }}
                    </button>

                    @if ($editingGoal)
                        <a href="{{ route('study-planner.index') }}" class="text-action">{{ __('Cancel editing') }}</a>
                    @endif

                </form>

            @else

                <div class="academic-empty">
                    <span class="empty-symbol">📚</span>

                    <h3>{{ __('No active courses') }}</h3>

                    <p>
                        {{ __('Add courses in Academic before creating subject-specific study goals.') }}
                    </p>
                </div>

            @endif


            <!-- Goal Progress -->
            <div class="study-goal-list">

                <div class="study-goal-heading">
                    <h3>{{ __('Your Progress') }}</h3>
                    <span>{{ __('This Week') }}</span>
                </div>

                @forelse ($goals as $goal)

                    <div class="study-goal-item">

                        <div class="study-goal-top">

                            <div class="study-goal-subject">
                                <span
                                    class="subject-color-dot"
                                    style="background: {{ $goal->course->color }}">
                                </span>

                                <strong>{{ $goal->course->name }}</strong>
                            </div>

                            <span class="study-goal-percentage">
                                {{ $goal->progress }}%
                            </span>

                        </div>

                        <div class="core-item-actions study-goal-actions">
                            <a href="{{ route('study-planner.index', ['edit_goal' => $goal->id]) }}#goal-form" class="text-action">{{ __('Edit') }}</a>
                            <form action="{{ route('study-planner.goals.destroy', $goal) }}" method="POST" data-confirm="{{ __('Delete this weekly study goal?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-action delete-action">{{ __('Delete') }}</button>
                            </form>
                        </div>


                        <div class="progress-track">
                            <div
                                class="progress-fill"
                                style="
                                    width: {{ $goal->progress }}%;
                                    background: {{ $goal->course->color }};
                                ">
                            </div>
                        </div>


                        <div class="study-goal-meta">
                            <span>
                                {{ intdiv($goal->completed_minutes, 60) }}h
                                {{ $goal->completed_minutes % 60 }}m completed
                            </span>

                            <span>
                                {{ number_format($goal->target_minutes / 60, 1) }}h target
                            </span>
                        </div>

                    </div>

                @empty

                    <div class="academic-empty compact-empty">
                        <span class="empty-symbol">🎯</span>

                        <h3>{{ __('No weekly goals yet') }}</h3>

                        <p>
                            {{ __('Set your first study target using the form above.') }}
                        </p>
                    </div>

                @endforelse

            </div>

        </article>

    </section>


    <!-- Recent Study Sessions -->
    <section class="z-panel study-history-panel">

        <div class="z-panel-heading">
            <div>
                <h2>{{ __('Recent Study Sessions') }}</h2>
                <p>{{ __('Your latest completed focus sessions.') }}</p>
            </div>

            <span class="task-total-badge">
                {{ $recentSessions->count() }} sessions
            </span>
        </div>


        @if ($recentSessions->isNotEmpty())

            <div class="study-session-list">

                @foreach ($recentSessions as $session)

                    <div class="study-session-item">

                        <span class="study-session-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M12 7v5l3 2"/>
                            </svg>
                        </span>

                        <div class="study-session-detail">

                            <strong>
                                {{ $session->course?->name ?? __('Personal / General Study') }}
                            </strong>

                            <span>
                                {{ $session->completed_at->translatedFormat('d M Y · H:i') }}
                            </span>

                            @if ($session->notes)
                                <small>{{ $session->notes }}</small>
                            @endif

                        </div>

                        <div class="study-session-actions">
                            <strong class="study-session-duration">
                                {{ $session->duration_minutes }} min
                            </strong>
                            <form action="{{ route('study-planner.sessions.destroy', $session) }}" method="POST" data-confirm="{{ __('Delete this study session?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-action delete-action">{{ __('Delete') }}</button>
                            </form>
                        </div>

                    </div>

                @endforeach

            </div>

        @else

            <div class="academic-empty">
                <span class="empty-symbol">⏱️</span>

                <h3>{{ __('No study sessions yet') }}</h3>

                <p>
                    {{ __('Complete your first Pomodoro session to see your study history here.') }}
                </p>
            </div>

        @endif

    </section>

</div>


<!-- POMODORO TIMER SCRIPT -->
@php
    $timerMessages = [
        'preferenceSaveFailed' => __('The preference could not be saved.'),
        'focusDurationSaved' => __('Focus duration saved to your account.'),
        'focusDurationSyncFailed' => __('Focus duration changed for this session, but could not be synced.'),
        'focusDurationUpdated' => __('Focus duration updated.'),
        'ready' => __('Ready when you are.'),
        'focusCompleted' => __('Focus session completed! Great job.'),
        'breakCompleted' => __('Break completed. Ready to focus again?'),
        'stayFocused' => __('Stay focused. You got this!'),
        'paused' => __('Session paused. Resume whenever ready.'),
        'reset' => __('Timer reset. Ready when you are.'),
        'focusLabel' => __('FOCUS SESSION'),
        'shortBreakLabel' => __('SHORT BREAK'),
        'longBreakLabel' => __('LONG BREAK'),
    ];
@endphp

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const timerMessages = @json($timerMessages);

        
        const timerDisplay = document.getElementById('timer-display');
        const timerLabel = document.getElementById('timer-label');
        const timerStatus = document.getElementById('timer-status');
        const timerProgress = document.getElementById('timer-progress');
        
        const startButton = document.getElementById('timer-start');
        const pauseButton = document.getElementById('timer-pause');
        const resetButton = document.getElementById('timer-reset');
        
    const modeButtons = document.querySelectorAll('.pomodoro-mode');
    
    // Focus duration controls
    const focusSetting = document.getElementById(
        'focus-duration-setting'
    );

    const focusInput = document.getElementById('focus-duration');
    
    const focusMinus = document.getElementById(
        'focus-duration-minus'
    );
    
    const focusPlus = document.getElementById(
        'focus-duration-plus'
    );
    
    const completionForm = document.getElementById(
        'completed-session-form'
    );

    const courseSelect = document.getElementById('timer-course');
    
    const completedCourse = document.getElementById(
        'completed-course-id'
    );
    
    const completedDuration = document.getElementById(
        'completed-duration'
    );
    
    const completedStartedAt = document.getElementById(
        'completed-started-at'
    );
    
    
    // Timer preferences are loaded from the signed-in user's account.
    const MIN_FOCUS = 25;
    const MAX_FOCUS = 180;
    const STEP_FOCUS = 5;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const focusSaveUrl = document.querySelector('.pomodoro-panel')?.dataset.focusSaveUrl;
    const shortBreakMinutes = Number(document.querySelector('.pomodoro-panel')?.dataset.shortBreakDuration || 5);
    const longBreakMinutes = Number(document.querySelector('.pomodoro-panel')?.dataset.longBreakDuration || 15);

    let focusDurationMinutes = MIN_FOCUS;
    
    function normalizeDuration(value) {
        let minutes = Number(value);

        if (!Number.isFinite(minutes)) {
            return MIN_FOCUS;
        }

        minutes = Math.min(MAX_FOCUS, Math.max(MIN_FOCUS, minutes));

        return MIN_FOCUS + Math.round((minutes - MIN_FOCUS) / STEP_FOCUS) * STEP_FOCUS;
    }

    focusDurationMinutes = normalizeDuration(
        document.querySelector('.pomodoro-panel')?.dataset.focusDuration || MIN_FOCUS
    );
    focusInput.value = focusDurationMinutes;

    const modes = {
        focus: {
            label: timerMessages.focusLabel
        },
        short: {
            label: timerMessages.shortBreakLabel,
            duration: shortBreakMinutes * 60
        },
        long: {
            label: timerMessages.longBreakLabel,
            duration: longBreakMinutes * 60
        }
    };
    
    
    let currentMode = 'focus';
    let remainingSeconds = getDuration('focus');
    
    let interval = null;
    let startedAt = null;
    let isCompleted = false;
    
    
    // Get duration based on selected mode
    function getDuration(mode) {
        
        if (mode === 'focus') {
            return focusDurationMinutes * 60;
        }
        
        return modes[mode].duration;
    }
    
    
    // Save the focus duration to this user's account preferences.
    async function saveFocusDuration() {
        if (!csrfToken || !focusSaveUrl) {
            return;
        }

        try {
            const response = await fetch(focusSaveUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    focus_duration_minutes: focusDurationMinutes
                })
            });

            if (!response.ok) {
                throw new Error(timerMessages.preferenceSaveFailed);
            }

            timerStatus.textContent = timerMessages.focusDurationSaved;
        } catch (error) {
            timerStatus.textContent = timerMessages.focusDurationSyncFailed;
        }
    }


    // Update timer display
    function formatTime(seconds) {

        const minutes = Math.floor(seconds / 60);
        const remaining = seconds % 60;
        
        return String(minutes).padStart(2, '0')
        + ':'
        + String(remaining).padStart(2, '0');
        
    }
    
    
    function updateDisplay() {
        
        timerDisplay.textContent = formatTime(remainingSeconds);
        
        const totalSeconds = getDuration(currentMode);
        
        const percentage = (
            remainingSeconds / totalSeconds
        ) * 100;
        
        timerProgress.style.width = percentage + '%';
        
    }
    
    
    // Update Focus duration controls
    function updateFocusControls() {
        
        const isFocus = currentMode === 'focus';
        
        focusSetting.hidden = !isFocus;
        
        const locked = (
            interval !== null ||
            startedAt !== null ||
            isCompleted
        );
        
        focusInput.disabled = locked;
        focusMinus.disabled = locked;
        focusPlus.disabled = locked;
        
    }
    
    
    // Handle duration changes
    function applyFocusDuration(value) {
        
        focusDurationMinutes = normalizeDuration(value);
        
        focusInput.value = focusDurationMinutes;
        
        saveFocusDuration();
        
        if (
            currentMode === 'focus' &&
            interval === null &&
            startedAt === null &&
            !isCompleted
        ) {
            
            remainingSeconds = getDuration('focus');
            
            timerStatus.textContent = timerMessages.focusDurationUpdated;
            
            updateDisplay();
            
        }
        
    }
    
    
    function localDateTimeForServer() {
        
        const date = new Date();

        const pad = value => String(value).padStart(2, '0');
        
        return date.getFullYear() + '-'
        + pad(date.getMonth() + 1) + '-'
        + pad(date.getDate()) + ' '
        + pad(date.getHours()) + ':'
        + pad(date.getMinutes()) + ':'
        + pad(date.getSeconds());
        
    }

    
    // Switch timer modes
    function setMode(mode) {
        
        clearInterval(interval);
        
        interval = null;
        startedAt = null;
        isCompleted = false;
        
        currentMode = mode;
        
        remainingSeconds = getDuration(mode);
        
        completionForm.hidden = true;
        
        modeButtons.forEach(function (button) {
            
            button.classList.toggle(
                'active-mode',
                button.dataset.mode === mode
            );

        });
        
        timerLabel.textContent = modes[mode].label;

        timerStatus.textContent = timerMessages.ready;
        
        startButton.disabled = false;
        pauseButton.disabled = true;
        
        updateFocusControls();
        updateDisplay();
        
    }
    
    
    // Timer completion
    function completeTimer() {
        
        clearInterval(interval);
        
        interval = null;
        remainingSeconds = 0;
        
        updateDisplay();
        
        startButton.disabled = true;
        pauseButton.disabled = true;
        
        if (currentMode === 'focus') {

            isCompleted = true;
            
            timerStatus.textContent =
            timerMessages.focusCompleted;
            
            completedCourse.value = courseSelect.value;
            
            // Use the selected focus duration
            completedDuration.value = focusDurationMinutes;
            
            completedStartedAt.value = startedAt;
            
            completionForm.hidden = false;
            
            updateFocusControls();
            
        } else {
            
            timerStatus.textContent =
            timerMessages.breakCompleted;
            
        }
        
    }
    
    
    // Start timer
    function startTimer() {
        
        if (interval !== null || isCompleted) {
            return;
        }
        
        if (!startedAt && currentMode === 'focus') {
            
            startedAt = localDateTimeForServer();
            
        }
        
        startButton.disabled = true;
        pauseButton.disabled = false;
        
        updateFocusControls();
        
        timerStatus.textContent = timerMessages.stayFocused;
        
        interval = setInterval(function () {

            remainingSeconds--;
            
            updateDisplay();
            
            if (remainingSeconds <= 0) {
                completeTimer();
            }
            
        }, 1000);
        
    }
    
    
    // Pause timer
    function pauseTimer() {
        
        if (interval === null) {
            return;
        }
        
        clearInterval(interval);
        
        interval = null;
        
        startButton.disabled = false;
        pauseButton.disabled = true;
        
        timerStatus.textContent =
        timerMessages.paused;
        
        updateFocusControls();
        
    }
    
    
    // Reset timer
    function resetTimer() {
        
        clearInterval(interval);
        
        interval = null;
        startedAt = null;
        isCompleted = false;

        remainingSeconds = getDuration(currentMode);

        completionForm.hidden = true;
        
        startButton.disabled = false;
        pauseButton.disabled = true;
        
        timerStatus.textContent =
        timerMessages.reset;
        
        updateFocusControls();
        updateDisplay();
        
    }
    
    
    // Button events
    startButton.addEventListener('click', startTimer);
    
    pauseButton.addEventListener('click', pauseTimer);
    
    resetButton.addEventListener('click', resetTimer);
    
    
    // Mode selection
    modeButtons.forEach(function (button) {
        
        button.addEventListener('click', function () {
            
            setMode(button.dataset.mode);
            
        });
        
    });
    
    
    // Manual duration input
    focusInput.addEventListener('change', function () {
        
        applyFocusDuration(focusInput.value);
        
    });
    
    // Decrease duration
    focusMinus.addEventListener('click', function () {
        
        applyFocusDuration(
            focusDurationMinutes - STEP_FOCUS
        );
        
    });
    
    
    // Increase duration
    focusPlus.addEventListener('click', function () {
        
        applyFocusDuration(
            focusDurationMinutes + STEP_FOCUS
        );
        
    });
    
    
    // Save completed session
    completionForm.addEventListener('submit', function () {
        
        if (!isCompleted || currentMode !== 'focus') {
            return;
        }
        
        completedCourse.value = courseSelect.value;
        
        completedDuration.value = focusDurationMinutes;
        
        completedStartedAt.value = startedAt;
        
    });
    
    
    // Initial display
    updateFocusControls();
    updateDisplay();
    
});
</script>
@endsection