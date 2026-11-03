
@extends('layouts.app')

@section('title', 'Academic')

@section('content')

<div class="academic-page">

    <!-- Page Heading -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">ACADEMIC MANAGEMENT</span>
            <h1>My Academics <span>✦</span></h1>
            <p>Manage your semesters, courses, and class schedules.</p>
        </div>

        <a href="#semester-form" class="academic-primary-btn">
            <span>+</span> Add Semester
        </a>
    </section>


    <!-- Success Message -->
    @if (session('success'))
        <div class="academic-alert success-alert">
            <span>✓</span>
            {{ session('success') }}
        </div>
    @endif


    <!-- Validation Errors -->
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


    <div class="academic-grid">

        <!-- LEFT: Semester Management -->
        <div class="academic-column">

            <section class="z-panel">

                <div class="z-panel-heading">
                    <div>
                        <h2>Semester Management</h2>
                        <p>Create and organize your academic periods.</p>
                    </div>
                </div>

                <form
                    id="semester-form"
                    action="{{ route('academic.semesters.store') }}"
                    method="POST"
                    class="academic-form">

                    @csrf

                    <div class="academic-field">
                        <label for="semester-name">Semester Name</label>
                        <input
                            id="semester-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Example: Semester Ganjil"
                            required>
                    </div>

                    <div class="academic-form-row">

                        <div class="academic-field">
                            <label for="academic-year">Academic Year</label>
                            <input
                                id="academic-year"
                                type="text"
                                name="academic_year"
                                value="{{ old('academic_year') }}"
                                placeholder="2026/2027"
                                pattern="[0-9]{4}/[0-9]{4}"
                                title="Use the format 2026/2027"
                                required>
                        </div>

                        <div class="academic-field">
                            <label for="term">Period</label>
                            <select id="term" name="term" required>
                                <option value="">Select period</option>

                                <option value="Ganjil"
                                    @selected(old('term') === 'Ganjil')>
                                    Ganjil
                                </option>

                                <option value="Genap"
                                    @selected(old('term') === 'Genap')>
                                    Genap
                                </option>
                            </select>
                        </div>

                    </div>

                    <div class="academic-form-row">

                        <div class="academic-field">
                            <label for="start-date">Start Date</label>
                            <input
                                id="start-date"
                                type="date"
                                name="start_date"
                                value="{{ old('start_date') }}">
                        </div>

                        <div class="academic-field">
                            <label for="end-date">End Date</label>
                            <input
                                id="end-date"
                                type="date"
                                name="end_date"
                                value="{{ old('end_date') }}">
                        </div>

                    </div>

                    <label class="academic-checkbox">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active'))>

                        <span>Set as active semester</span>
                    </label>

                    <button type="submit" class="academic-primary-btn full-btn">
                        Save Semester
                    </button>

                </form>

            </section>


            <!-- Existing Semesters -->
            <section class="z-panel">

                <div class="z-panel-heading">
                    <div>
                        <h2>Your Semesters</h2>
                        <p>{{ $semesters->count() }} semester(s) registered</p>
                    </div>
                </div>

                <div class="semester-list">

                    @forelse ($semesters as $semester)

                        <div class="semester-item
                            {{ $selectedSemester && $selectedSemester->id === $semester->id ? 'selected-semester' : '' }}">

                            <a
                                class="semester-info"
                                href="{{ route('academic.index', ['semester' => $semester->id]) }}">

                                <span class="semester-icon">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>
                                    </svg>
                                </span>

                                <span class="semester-copy">
                                    <strong>{{ $semester->name }}</strong>

                                    <small>
                                        {{ $semester->academic_year }}
                                        · {{ $semester->term }}
                                    </small>
                                </span>

                            </a>

                            <div class="semester-actions">

                                @if ($semester->is_active)
                                    <span class="active-badge">Active</span>
                                @else
                                    <form
                                        action="{{ route('academic.semesters.activate', $semester) }}"
                                        method="POST">

                                        @csrf

                                        <button
                                            type="submit"
                                            class="text-action">
                                            Set Active
                                        </button>

                                    </form>
                                @endif

                            </div>

                        </div>

                    @empty

                        <div class="academic-empty">
                            <span class="empty-symbol">📚</span>

                            <h3>No semesters yet</h3>

                            <p>
                                Add your first semester using the form above.
                            </p>
                        </div>

                    @endforelse

                </div>

            </section>

        </div>


        <!-- RIGHT: Course Management -->
        <div class="academic-column">

            <section class="z-panel">

                <div class="z-panel-heading">
                    <div>
                        <h2>Add a Course</h2>

                        <p>
                            @if ($selectedSemester)
                                {{ $selectedSemester->name }}
                                · {{ $selectedSemester->academic_year }}
                            @else
                                Select or create a semester first.
                            @endif
                        </p>
                    </div>
                </div>


                @if ($selectedSemester)

                    <form
                        action="{{ route('academic.courses.store') }}"
                        method="POST"
                        class="academic-form">

                        @csrf

                        <input
                            type="hidden"
                            name="semester_id"
                            value="{{ $selectedSemester->id }}">

                        <div class="academic-field">
                            <label for="course-name">Course Name</label>

                            <input
                                id="course-name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                placeholder="Example: Pemrograman Web"
                                required>
                        </div>

                        <div class="academic-form-row">

                            <div class="academic-field">
                                <label for="course-code">Course Code</label>

                                <input
                                    id="course-code"
                                    type="text"
                                    name="code"
                                    value="{{ old('code') }}"
                                    placeholder="Example: IF204">
                            </div>

                            <div class="academic-field">
                                <label for="course-sks">Credits (SKS)</label>

                                <input
                                    id="course-sks"
                                    type="number"
                                    name="sks"
                                    id="course-sks"
                                    value="{{ old('sks', 2) }}"
                                    min="1"
                                    max="8"
                                    required>
                            </div>

                        </div>

                        <div class="academic-field">
                            <label for="lecturer">Lecturer</label>

                            <input
                                id="lecturer"
                                type="text"
                                name="lecturer"
                                value="{{ old('lecturer') }}"
                                placeholder="Lecturer's name">
                        </div>

                        <div class="academic-field">
                            <label for="class-day">Class Day</label>

                            <select id="class-day" name="day_of_week">
                                <option value="">Not scheduled yet</option>

                                @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $day)
                                    <option
                                        value="{{ $day }}"
                                        @selected(old('day_of_week') === $day)>
                                        {{ $day }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="academic-form-row">

                            <div class="academic-field">
                                <label for="start-time">Start Time</label>
                                <input
                                    id="start-time"
                                    type="time"
                                    name="start_time"
                                    value="{{ old('start_time') }}">
                            </div>

                            <div class="academic-field">
                                <label for="end-time">End Time</label>
                                <input
                                    id="end-time"
                                    type="time"
                                    name="end_time"
                                    value="{{ old('end_time') }}">
                            </div>

                        </div>

                        <div class="academic-form-row">

                            <div class="academic-field">
                                <label for="room">Room</label>
                                <input
                                    id="room"
                                    type="text"
                                    name="room"
                                    value="{{ old('room') }}"
                                    placeholder="Example: Lab 2">
                            </div>

                            <div class="academic-field">
                                <label for="course-color">Course Color</label>
                                <input
                                    id="course-color"
                                    class="color-input"
                                    type="color"
                                    name="color"
                                    value="{{ old('color', '#786BF6') }}">
                            </div>

                        </div>

                        <button type="submit" class="academic-primary-btn full-btn">
                            + Add Course
                        </button>

                    </form>

                @else

                    <div class="academic-empty">
                        <span class="empty-symbol">📖</span>

                        <h3>Choose a semester first</h3>

                        <p>
                            Create a semester or select one from the list
                            to start adding courses.
                        </p>
                    </div>

                @endif

            </section>


            <!-- Courses in Selected Semester -->
            <section class="z-panel">

                <div class="z-panel-heading">
                    <div>
                        <h2>Course List</h2>

                        <p>
                            @if ($selectedSemester)
                                {{ $selectedSemester->courses->count() }}
                                course(s) in this semester
                            @else
                                No semester selected
                            @endif
                        </p>
                    </div>
                </div>

                @if ($selectedSemester && $selectedSemester->courses->isNotEmpty())

                    <div class="course-list">

                        @foreach ($selectedSemester->courses as $course)

                            <div class="course-item">

                                <span
                                    class="course-color"
                                    style="background-color: {{ $course->color }}">
                                </span>

                                <div class="course-info">
                                    <strong>{{ $course->name }}</strong>

                                    <small>
                                        {{ $course->code ?: 'No course code' }}
                                        · {{ $course->sks }} SKS
                                    </small>

                                    <small>
                                        @if ($course->day_of_week)
                                            {{ $course->day_of_week }}
                                        @endif

                                        @if ($course->start_time && $course->end_time)
                                            · {{ substr($course->start_time, 0, 5) }}
                                            – {{ substr($course->end_time, 0, 5) }}
                                        @endif

                                        @if ($course->room)
                                            · {{ $course->room }}
                                        @endif
                                    </small>

                                </div>

                            </div>

                        @endforeach

                    </div>

                @else

                    <div class="academic-empty compact-empty">
                        <span class="empty-symbol">🗂️</span>

                        <h3>No courses yet</h3>

                        <p>
                            Courses you add will appear here.
                        </p>
                    </div>

                @endif

            </section>

        </div>

    </div>

</div>

@endsection
