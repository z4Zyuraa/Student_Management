<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PhoneOtpController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudyPlannerController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authenticated Plant3ra pages
|--------------------------------------------------------------------------
|
| Every page that displays or changes personal academic, financial, calendar,
| task, or study data must require a signed-in user.
|
*/
Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Academic
    Route::get('/academic', [AcademicController::class, 'index'])->name('academic.index');
    Route::post('/academic/semesters', [AcademicController::class, 'storeSemester'])->name('academic.semesters.store');
    Route::post('/academic/semesters/{semester}/activate', [AcademicController::class, 'activateSemester'])->name('academic.semesters.activate');
    Route::patch('/academic/semesters/{semester}', [AcademicController::class, 'updateSemester'])->name('academic.semesters.update');
    Route::delete('/academic/semesters/{semester}', [AcademicController::class, 'destroySemester'])->name('academic.semesters.destroy');
    Route::post('/academic/courses', [AcademicController::class, 'storeCourse'])->name('academic.courses.store');
    Route::patch('/academic/courses/{course}', [AcademicController::class, 'updateCourse'])->name('academic.courses.update');
    Route::delete('/academic/courses/{course}', [AcademicController::class, 'destroyCourse'])->name('academic.courses.destroy');

    // Finance
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::post('/finance/transactions', [FinanceController::class, 'store'])->name('finance.transactions.store');
    Route::patch('/finance/transactions/{transaction}', [FinanceController::class, 'update'])->name('finance.transactions.update');
    Route::delete('/finance/transactions/{transaction}', [FinanceController::class, 'destroy'])->name('finance.transactions.destroy');
    Route::put('/finance/budget', [FinanceController::class, 'updateBudget'])->name('finance.budget.update');

    // Tasks
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status.update');

    // Study planner and Pomodoro sessions
    Route::get('/study-planner', [StudyPlannerController::class, 'index'])->name('study-planner.index');
    Route::post('/study-planner/goals', [StudyPlannerController::class, 'storeGoal'])->name('study-planner.goals.store');
    Route::patch('/study-planner/goals/{goal}', [StudyPlannerController::class, 'updateGoal'])->name('study-planner.goals.update');
    Route::delete('/study-planner/goals/{goal}', [StudyPlannerController::class, 'destroyGoal'])->name('study-planner.goals.destroy');
    Route::post('/study-planner/sessions', [StudyPlannerController::class, 'storeSession'])->name('study-planner.sessions.store');
    Route::delete('/study-planner/sessions/{session}', [StudyPlannerController::class, 'destroySession'])->name('study-planner.sessions.destroy');

    // Calendar
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/events', [CalendarController::class, 'store'])->name('calendar.events.store');
    Route::patch('/calendar/events/{event}', [CalendarController::class, 'update'])->name('calendar.events.update');
    Route::delete('/calendar/events/{event}', [CalendarController::class, 'destroy'])->name('calendar.events.destroy');

    // Statistics
    Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics.index');

    // Notification center and read-state actions
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifications/{notification}/unread', [NotificationController::class, 'markAsUnread'])->name('notifications.unread');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/account', [SettingsController::class, 'updateAccount'])->name('settings.account.update');
    Route::put('/settings/appearance', [SettingsController::class, 'updateAppearance'])->name('settings.appearance.update');
    Route::put('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications.update');
    Route::put('/settings/study', [SettingsController::class, 'updateStudy'])->name('settings.study.update');
    Route::put('/settings/language', [SettingsController::class, 'updateLanguage'])->name('settings.language.update');
    Route::patch('/settings/study/focus-duration', [SettingsController::class, 'updateFocusDuration'])
        ->name('settings.study.focus-duration');

});

/*
|--------------------------------------------------------------------------
| Guest-only authentication helpers
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::post('/phone/register/request-otp', [PhoneOtpController::class, 'requestRegistrationOtp'])
        ->name('phone.register.request');
    Route::post('/phone/register/verify-otp', [PhoneOtpController::class, 'verifyRegistrationOtp'])
        ->name('phone.register.verify');

    Route::post('/phone/login/request-otp', [PhoneOtpController::class, 'requestLoginOtp'])
        ->name('phone.login.request');
    Route::post('/phone/login/verify-otp', [PhoneOtpController::class, 'verifyLoginOtp'])
        ->name('phone.login.verify');

    Route::view('/phone/login', 'auth.phone-login')->name('phone.login');
    Route::view('/phone/register', 'auth.phone-register')->name('phone.register');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('google.callback');
});
