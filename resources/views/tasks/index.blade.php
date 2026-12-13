@extends('layouts.app')

@section('title', __('Tasks'))

@section('content')

<div class="tasks-page">

    <!-- Heading -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">{{ __('TASK MANAGEMENT') }}</span>
            <h1>{{ __('My Tasks') }} <span>✦</span></h1>
            <p>{{ __('Organize your assignments and stay ahead of deadlines.') }}</p>
        </div>

        <a href="#task-form" class="academic-primary-btn">
            <span>+</span> {{ __('Add Task') }}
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
            <strong>{{ __('Please check your input:') }}</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <!-- Task Statistics -->
    <section class="task-summary-grid">

        <article class="task-summary-card">
            <div class="task-summary-top">
                <span>{{ __('Active Tasks') }}</span>
                <span class="task-summary-icon icon-purple">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="4" y="4" width="16" height="17" rx="2"/>
                        <path d="M9 4V2.5h6V4M8 12h8M8 16h5"/>
                    </svg>
                </span>
            </div>
            <h2>{{ $totalActive }}</h2>
            <p>{{ __('Tasks waiting to be completed') }}</p>
        </article>

        <article class="task-summary-card">
            <div class="task-summary-top">
                <span>{{ __('Completed') }}</span>
                <span class="task-summary-icon icon-green">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 2.5 2.5L16 9"/>
                    </svg>
                </span>
            </div>
            <h2>{{ $totalCompleted }}</h2>
            <p>{{ __('Successfully completed tasks') }}</p>
        </article>

        <article class="task-summary-card">
            <div class="task-summary-top">
                <span>{{ __('Overdue') }}</span>
                <span class="task-summary-icon icon-orange">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>
            <h2>{{ $totalOverdue }}</h2>
            <p>{{ __('Tasks past their deadlines') }}</p>
        </article>

    </section>


    <!-- Main Content -->
    <section class="tasks-workspace">

        <!-- Add Task Form -->
        <article class="z-panel task-form-panel" id="task-form">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ $editingTask ? __('Edit Task') : __('Create New Task') }}</h2>
                    <p>{{ $editingTask ? __('Update the details of this task.') : __('Add a new assignment or personal task.') }}</p>
                </div>

                <span class="task-form-mark">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
            </div>

            <form
                action="{{ $editingTask ? route('tasks.update', $editingTask) : route('tasks.store') }}"
                method="POST"
                class="task-form">

                @csrf
                @if ($editingTask)
                    @method('PATCH')
                @endif

                <div class="academic-field">
                    <label for="task-title">{{ __('Task Title') }}</label>
                    <input
                        id="task-title"
                        type="text"
                        name="title"
                        value="{{ old('title', $editingTask?->title) }}"
                        placeholder="{{ __('Example: Complete database assignment') }}"
                        required>
                </div>

                <div class="academic-field">
                    <label for="task-course">{{ __('Related Course') }}</label>
                    <select id="task-course" name="course_id">
                        <option value="">{{ __('Personal / Other task') }}</option>

                        @foreach ($courses as $course)
                            <option
                                value="{{ $course->id }}"
                                @selected((string) old('course_id', $editingTask?->course_id) === (string) $course->id)>
                                {{ $course->name }}{{ $course->semester ? ' · ' . $course->semester->academic_year . ' ' . $course->semester->term : '' }}
                            </option>
                        @endforeach
                    </select>

                    @if ($courses->isEmpty())
                        <small class="task-field-hint">
                            {{ __('No courses available. You can still create personal tasks.') }}
                        </small>
                    @endif
                </div>

                <div class="academic-field">
                    <label for="task-description">{{ __('Description') }}</label>
                    <textarea
                        id="task-description"
                        name="description"
                        rows="3">{{ old('description', $editingTask?->description) }}</textarea>
                </div>

                <div class="academic-field">
                    <label for="task-deadline">{{ __('Deadline') }}</label>
                    <input
                        id="task-deadline"
                        type="datetime-local"
                        name="deadline"
                        value="{{ old('deadline', $editingTask?->deadline?->format('Y-m-d\TH:i')) }}">
                </div>

                <div class="academic-field">
                    <label for="task-priority">{{ __('Priority') }}</label>
                    <select id="task-priority" name="priority" required>
                        <option value="low" @selected(old('priority', $editingTask?->priority ?? 'normal') === 'low')>
                            {{ __('Low') }}
                        </option>
                        <option value="normal" @selected(old('priority', $editingTask?->priority ?? 'normal') === 'normal')>
                            {{ __('Normal') }}
                        </option>
                        <option value="high" @selected(old('priority', $editingTask?->priority ?? 'normal') === 'high')>
                            {{ __('High') }}
                        </option>
                    </select>
                </div>

                <button type="submit" class="academic-primary-btn full-btn">
                    {{ $editingTask ? __('Save Task Changes') : __('+ Create Task') }}
                </button>

                @if ($editingTask)
                    <a href="{{ route('tasks.index') }}" class="text-action">{{ __('Cancel editing') }}</a>
                @endif

            </form>
        </article>


        <!-- Task List -->
        <article class="z-panel task-list-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ __('All Tasks') }}</h2>
                    <p>{{ __('Track your assignments and progress.') }}</p>
                </div>

                <span class="task-total-badge">
                    {{ $tasks->total() }} tasks
                </span>
            </div>


            <!-- Task Search -->
            <form action="{{ route('tasks.index') }}" method="GET" class="core-filter-form">
                <input type="hidden" name="status" value="{{ $selectedStatus }}">
                <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('Search task title or description...') }}" aria-label="Search tasks">
                <button type="submit" class="task-update-btn">{{ __('Search') }}</button>
                @if ($search !== '')
                    <a href="{{ route('tasks.index', ['status' => $selectedStatus]) }}" class="text-action">{{ __('Clear') }}</a>
                @endif
            </form>

            <!-- Status Filter -->
            <div class="task-filter-list">
                <a
                    href="{{ route('tasks.index') }}"
                    class="task-filter-link {{ $selectedStatus === 'all' ? 'filter-active' : '' }}">
                    {{ __('All') }}
                </a>

                <a
                    href="{{ route('tasks.index', ['status' => 'todo', 'search' => $search]) }}"
                    class="task-filter-link {{ $selectedStatus === 'todo' ? 'filter-active' : '' }}">
                    {{ __('To Do') }}
                </a>

                <a
                    href="{{ route('tasks.index', ['status' => 'in_progress', 'search' => $search]) }}"
                    class="task-filter-link {{ $selectedStatus === 'in_progress' ? 'filter-active' : '' }}">
                    {{ __('In Progress') }}
                </a>

                <a
                    href="{{ route('tasks.index', ['status' => 'completed', 'search' => $search]) }}"
                    class="task-filter-link {{ $selectedStatus === 'completed' ? 'filter-active' : '' }}">
                    {{ __('Completed') }}
                </a>
            </div>


            <!-- Task Items -->
            @if ($tasks->isNotEmpty())

                <div class="task-list">

                    @foreach ($tasks as $task)

                        <div class="task-item
                            {{ $task->status === 'completed' ? 'task-is-completed' : '' }}">

                            <div class="task-item-main">

                                <div class="task-item-heading">
                                    <h3>{{ $task->title }}</h3>

                                    <span class="priority-badge
                                        priority-{{ $task->priority }}">
                                        {{ ucfirst($task->priority) }}
                                    </span>
                                </div>

                                <p class="task-course-name">
                                    {{ $task->course?->name ?? __('Personal / Other task') }}
                                </p>

                                @if ($task->description)
                                    <p class="task-description">
                                        {{ $task->description }}
                                    </p>
                                @endif

                                <div class="task-meta">

                                    @if ($task->deadline)
                                        <span class="task-deadline
                                            {{ $task->status !== 'completed' && $task->deadline->isPast() ? 'deadline-overdue' : '' }}">

                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"/>
                                                <path d="M12 7v5l3 2"/>
                                            </svg>

                                            {{ $task->deadline->translatedFormat('d M Y, H:i') }}

                                            @if ($task->status === 'completed')
                                                · Completed
                                            @elseif ($task->deadline->isPast())
                                                · Overdue
                                            @else
                                                · {{ $task->deadline->diffForHumans() }}
                                            @endif
                                        </span>
                                    @else
                                        <span class="task-no-deadline">
                                            {{ __('No deadline') }}
                                        </span>
                                    @endif

                                    <span class="task-status-badge status-{{ $task->status }}">
                                        {{ str_replace('_', ' ', ucfirst($task->status)) }}
                                    </span>

                                </div>

                            </div>


                            <!-- Update Status -->
                            <form
                                action="{{ route('tasks.status.update', $task) }}"
                                method="POST"
                                class="task-status-form">

                                @csrf
                                @method('PATCH')

                                <select
                                    name="status"
                                    aria-label="{{ __('Change status of :task', ['task' => $task->title]) }}">

                                    <option value="todo"
                                        @selected($task->status === 'todo')>
                                        {{ __('To Do') }}
                                    </option>

                                    <option value="in_progress"
                                        @selected($task->status === 'in_progress')>
                                        {{ __('In Progress') }}
                                    </option>

                                    <option value="completed"
                                        @selected($task->status === 'completed')>
                                        {{ __('Completed') }}
                                    </option>

                                </select>

                                <button type="submit" class="task-update-btn">
                                    {{ __('Update') }}
                                </button>

                            </form>

                            <div class="core-item-actions">
                                <a href="{{ route('tasks.index', ['edit_task' => $task->id]) }}#task-form" class="text-action">{{ __('Edit') }}</a>
                                <form action="{{ route('tasks.destroy', $task) }}" method="POST" data-confirm="{{ __('Delete this task?') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-action delete-action">{{ __('Delete') }}</button>
                                </form>
                            </div>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="academic-empty task-empty">
                    <span class="empty-symbol">📝</span>

                    <h3>{{ __('No tasks found') }}</h3>

                    <p>
                        {{ __('Add your first task or choose another status filter.') }}
                    </p>
                </div>

            @endif

            @if ($tasks->hasPages())
                <div class="task-pagination">
                    {{ $tasks->onEachSide(1)->links() }}
                </div>
            @endif

        </article>

    </section>

</div>
@endsection