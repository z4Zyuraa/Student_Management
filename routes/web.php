<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcademicController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudyPlannerController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\StatisticsController;

Route::get('/', [
    DashboardController::class, 
    'index'
])->name('dashboard');

Route::get('/academic', [
    AcademicController::class,
    'index',
])->name('academic.index');

Route::post('/academic/semesters', [
    AcademicController::class,
    'storeSemester',
])->name('academic.semesters.store');

Route::post('/academic/semesters/{semester}/activate', [
    AcademicController::class,
    'activateSemester',
])->name('academic.semesters.activate');

Route::post('/academic/courses', [
    AcademicController::class,
    'storeCourse',
])->name('academic.courses.store');

Route::patch('/academic/courses/{course}', [
    AcademicController::class,
    'updateCourse',
])->name('academic.courses.update');

Route::delete('/academic/courses/{course}', [
    AcademicController::class,
    'destroyCourse',
])->name('academic.courses.destroy');

Route::patch('/academic/semesters/{semester}', [
    AcademicController::class,
    'updateSemester',
])->name('academic.semesters.update');

Route::delete('/academic/semesters/{semester}', [
    AcademicController::class,
    'destroySemester',
])->name('academic.semesters.destroy');

Route::get('/finance', [
    FinanceController::class,
    'index',
])->name('finance.index');

Route::post('/finance/transactions', [
    FinanceController::class,
    'store',
])->name('finance.transactions.store');

Route::get('/tasks', [
    TaskController::class,
    'index',
])->name('tasks.index');

Route::post('/tasks', [
    TaskController::class,
    'store',
])->name('tasks.store');

Route::patch('/tasks/{task}/status', [
    TaskController::class,
    'updateStatus',
])->name('tasks.status.update');

Route::get('/study-planner', [
    StudyPlannerController::class,
    'index',
])->name('study-planner.index');

Route::post('/study-planner/goals', [
    StudyPlannerController::class,
    'storeGoal',
])->name('study-planner.goals.store');

Route::post('/study-planner/sessions', [
    StudyPlannerController::class,
    'storeSession',
])->name('study-planner.sessions.store');

Route::get('/calendar', [
    CalendarController::class,
    'index',
])->name('calendar.index');

Route::post('/calendar/events', [
    CalendarController::class,
    'store',
])->name('calendar.events.store');

Route::delete('/calendar/events/{event}', [
    CalendarController::class,
    'destroy',
])->name('calendar.events.destroy');

Route::get('/statistics', [
    StatisticsController::class,
    'index',
])->name('statistics.index');
