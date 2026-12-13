<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Semester;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\Transaction;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // Active semester and its courses belong to the signed-in user.
        $activeSemester = Semester::where('user_id', $userId)
            ->where('is_active', true)
            ->first();

        $activeCourses = $activeSemester
            ? $activeSemester->courses()->where('user_id', $userId)->orderBy('name')->get()
            : collect();

        // Get today's classes.
        $days = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $todayName = $days[now()->dayOfWeek];

        $todayCourses = $activeSemester
            ? $activeSemester->courses()
                ->where('user_id', $userId)
                ->where('day_of_week', $todayName)
                ->orderBy('start_time')
                ->get()
            : collect();

        // Task statistics are limited to the current user.
        $totalActiveTasks = Task::where('user_id', $userId)
            ->whereIn('status', ['todo', 'in_progress'])
            ->count();

        $totalCompletedTasks = Task::where('user_id', $userId)
            ->where('status', 'completed')
            ->count();

        $upcomingTasks = Task::with('course')
            ->where('user_id', $userId)
            ->whereIn('status', ['todo', 'in_progress'])
            ->whereNotNull('deadline')
            ->orderBy('deadline')
            ->take(4)
            ->get();

        // Finance summary belongs to the current user.
        $totalIncome = Transaction::where('user_id', $userId)
            ->where('type', 'income')
            ->sum('amount');

        $totalExpense = Transaction::where('user_id', $userId)
            ->where('type', 'expense')
            ->sum('amount');

        $balance = $totalIncome - $totalExpense;

        $recentTransactions = Transaction::where('user_id', $userId)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $upcomingEvents = CalendarEvent::where('user_id', $userId)
            ->whereDate('event_date', '>=', now()->toDateString())
            ->orderBy('event_date')
            ->orderByRaw('CASE WHEN is_all_day = 1 THEN 0 ELSE 1 END')
            ->orderBy('start_time')
            ->take(5)
            ->get();

        // Weekly study statistics belong to the current user.
        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $weeklyStudyQuery = StudySession::where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd]);

        $weeklyStudyMinutes = (clone $weeklyStudyQuery)->sum('duration_minutes');
        $weeklySessionsCount = (clone $weeklyStudyQuery)->count();

        return view('dashboard', compact(
            'activeSemester',
            'activeCourses',
            'todayCourses',
            'todayName',
            'totalActiveTasks',
            'totalCompletedTasks',
            'upcomingTasks',
            'totalIncome',
            'totalExpense',
            'balance',
            'recentTransactions',
            'upcomingEvents',
            'weeklyStudyMinutes',
            'weeklySessionsCount'
        ));
    }
}
