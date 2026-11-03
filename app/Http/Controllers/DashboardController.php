<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\CalendarEvent;
use App\Models\StudySession;

class DashboardController extends Controller
{
    public function index()
    {
        // Active semester and its courses
        $activeSemester = Semester::where('is_active', true)
            ->first();

        $activeCourses = $activeSemester
            ? $activeSemester->courses()->orderBy('name')->get()
            : collect();

        // Get today's classes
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
                ->where('day_of_week', $todayName)
                ->orderBy('start_time')
                ->get()
            : collect();

        // Task statistics
        $totalActiveTasks = Task::whereIn('status', [
            'todo',
            'in_progress',
        ])->count();

        $totalCompletedTasks = Task::where(
            'status',
            'completed'
        )->count();

        // Upcoming and overdue tasks
        $upcomingTasks = Task::with('course')
            ->whereIn('status', ['todo', 'in_progress'])
            ->whereNotNull('deadline')
            ->orderBy('deadline')
            ->take(4)
            ->get();

        // Finance summary
        $totalIncome = Transaction::where(
            'type',
            'income'
        )->sum('amount');

        $totalExpense = Transaction::where(
            'type',
            'expense'
        )->sum('amount');

        $balance = $totalIncome - $totalExpense;

        // Latest transactions
        $recentTransactions = Transaction::orderByDesc(
            'transaction_date'
        )
            ->orderByDesc('id')
            ->take(4)
            ->get();

        
        // Upcoming personal events
        $upcomingEvents = CalendarEvent::whereDate(
            'event_date',
            '>=',
            now()->toDateString()
        )
            ->orderBy('event_date')
            ->orderByRaw('CASE WHEN is_all_day = 1 THEN 0 ELSE 1 END')
            ->orderBy('start_time')
            ->take(5)
            ->get();

        
        // Weekly study statistics
        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $weeklyStudyMinutes = StudySession::whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->sum('duration_minutes');

        $weeklySessionsCount = StudySession::whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->count();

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