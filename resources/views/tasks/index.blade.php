@extends('layouts.app')

@section('title', 'Tasks')

@section('content')

<div class="tasks-page">

    <!-- Heading -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">TASK MANAGEMENT</span>
            <h1>My Tasks <span>✦</span></h1>
            <p>Organize your assignments and stay ahead of deadlines.</p>
        </div>

        <a href="#task-form" class="academic-primary-btn">
            <span>+</span> Add Task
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


    <!-- Task Statistics -->
    <section class="task-summary-grid">

        <article class="task-summary-card">
            <div class="task-summary-top">
                <span>Active Tasks</span>
                <span class="task-summary-icon icon-purple">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="4" y="4" width="16" height="17" rx="2"/>
                        <path d="M9 4V2.5h6V4M8 12h8M8 16h5"/>
                    </svg>
                </span>
            </div>
            <h2>{{ $totalActive }}</h2>
            <p>Tasks waiting to be completed</p>
        </article>

        <article class="task-summary-card">
            <div class="task-summary-top">
                <span>Completed</span>
                <span class="task-summary-icon icon-green">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 2.5 2.5L16 9"/>
                    </svg>
                </span>
            </div>
            <h2>{{ $totalCompleted }}</h2>
            <p>Successfully completed tasks</p>
        </article>

        <article class="task-summary-card">
            <div class="task-summary-top">
                <span>Overdue</span>
                <span class="task-summary-icon icon-orange">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>
            <h2>{{ $totalOverdue }}</h2>
            <p>Tasks past their deadlines</p>
        </article>

    </section>


    <!-- Main Content -->
    <section class="tasks-workspace">

        <!-- Add Task Form -->
        <article class="z-panel task-form-panel" id="task-form">

            <div class="z-panel-heading">
                <div>
                    <h2>Create New Task</h2>
                    <p>Add a new assignment or personal task.</p>
                </div>

                <span class="task-form-mark">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
            </div>

            <form
                action="{{ route('tasks.store') }}"
                method="POST"
                class="task-form">

                @csrf

                <div class="academic-field">
                    <label for="task-title">Task Title</label>
                    <input
                        id="task-title"
                        type="text"
                        name="title"
                        value="{{ old('title') }}"
                        placeholder="Example: Complete database assignment"
                        required>
                </div>

                <div class="academic-field">
                    <label for="task-course">Related Course</label>
                    <select id="task-course" name="course_id">
                        <option value="">Personal / Other task</option>

                        @foreach ($courses as $course)
                            <option
                                value="{{ $course->id }}"
                                @selected((string) old('course_id') === (string) $course->id)>
                                {{ $course->name }}
                            </option>
                        @endforeach
                    </select>

                    @if (!$activeSemester)
                        <small class="task-field-hint">
                            No active semester. You can still create personal tasks.
                        </small>
                    @endif
                </div>

                <div class="academic-field">
                    <label for="task-description">Description</label>
                    <textarea
                        id="task-description"
                        name="description"
                        rows="3"
                        placeholder="Add task details...">{{ old('description') }}</textarea>
                </div>

                <div class="academic-field">
                    <label for="task-deadline">Deadline</label>
                    <input
                        id="task-deadline"
                        type="datetime-local"
                        name="deadline"
                        value="{{ old('deadline') }}">
                </div>

                <div class="academic-field">
                    <label for="task-priority">Priority</label>
                    <select id="task-priority" name="priority" required>
                        <option value="low" @selected(old('priority', 'normal') === 'low')>
                            Low
                        </option>
                        <option value="normal" @selected(old('priority', 'normal') === 'normal')>
                            Normal
                        </option>
                        <option value="high" @selected(old('priority', 'normal') === 'high')>
                            High
                        </option>
                    </select>
                </div>

                <button type="submit" class="academic-primary-btn full-btn">
                    + Create Task
                </button>

            </form>
        </article>


        <!-- Task List -->
        <article class="z-panel task-list-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>All Tasks</h2>
                    <p>Track your assignments and progress.</p>
                </div>

                <span class="task-total-badge">
                    {{ $tasks->count() }} tasks
                </span>
            </div>


            <!-- Status Filter -->
            <div class="task-filter-list">
                <a
                    href="{{ route('tasks.index') }}"
                    class="task-filter-link {{ $selectedStatus === 'all' ? 'filter-active' : '' }}">
                    All
                </a>

                <a
                    href="{{ route('tasks.index', ['status' => 'todo']) }}"
                    class="task-filter-link {{ $selectedStatus === 'todo' ? 'filter-active' : '' }}">
                    To Do
                </a>

                <a
                    href="{{ route('tasks.index', ['status' => 'in_progress']) }}"
                    class="task-filter-link {{ $selectedStatus === 'in_progress' ? 'filter-active' : '' }}">
                    In Progress
                </a>

                <a
                    href="{{ route('tasks.index', ['status' => 'completed']) }}"
                    class="task-filter-link {{ $selectedStatus === 'completed' ? 'filter-active' : '' }}">
                    Completed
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
                                    {{ $task->course?->name ?? 'Personal / Other task' }}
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

                                            {{ $task->deadline->format('d M Y, H:i') }}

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
                                            No deadline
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
                                    aria-label="Change status of {{ $task->title }}">

                                    <option value="todo"
                                        @selected($task->status === 'todo')>
                                        To Do
                                    </option>

                                    <option value="in_progress"
                                        @selected($task->status === 'in_progress')>
                                        In Progress
                                    </option>

                                    <option value="completed"
                                        @selected($task->status === 'completed')>
                                        Completed
                                    </option>

                                </select>

                                <button type="submit" class="task-update-btn">
                                    Update
                                </button>

                            </form>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="academic-empty task-empty">
                    <span class="empty-symbol">📝</span>

                    <h3>No tasks found</h3>

                    <p>
                        Add your first task or choose another status filter.
                    </p>
                </div>

            @endif

        </article>

    </section>

</div>
@endsection