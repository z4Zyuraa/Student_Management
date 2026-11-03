<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Semester;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StatisticsController extends Controller
{
    public function index(Request $request)
    {
        // Selected month
        $monthInput = $request->query('month');

        $selectedMonth = now()->startOfMonth();

        if (
            is_string($monthInput) &&
            preg_match('/^\d{4}-\d{2}$/', $monthInput)
        ) {
            try {
                $selectedMonth = Carbon::createFromFormat(
                    'Y-m',
                    $monthInput
                )->startOfMonth();
            } catch (\Throwable $exception) {
                $selectedMonth = now()->startOfMonth();
            }
        }

        $monthStart = $selectedMonth->copy()->startOfMonth();
        $monthEnd = $selectedMonth->copy()->endOfMonth();

        // Monthly finance
        $monthlyTransactions = Transaction::whereBetween(
            'transaction_date',
            [
                $monthStart->toDateString(),
                $monthEnd->toDateString(),
            ]
        )->get();

        $monthlyIncome = $monthlyTransactions
            ->where('type', 'income')
            ->sum('amount');

        $monthlyExpense = $monthlyTransactions
            ->where('type', 'expense')
            ->sum('amount');

        $monthlyNet = $monthlyIncome - $monthlyExpense;

        $expenseCategories = $monthlyTransactions
            ->where('type', 'expense')
            ->groupBy('category')
            ->map(function ($items, $category) use ($monthlyExpense) {
                $amount = $items->sum('amount');

                return [
                    'name' => $category,
                    'amount' => $amount,
                    'percentage' => $monthlyExpense > 0
                        ? round(($amount / $monthlyExpense) * 100)
                        : 0,
                ];
            })
            ->sortByDesc('amount')
            ->values();

        // Monthly task statistics
        $tasksCreated = Task::whereBetween(
            'created_at',
            [$monthStart, $monthEnd]
        )->count();

        $monthlyCompletedTasks = Task::whereNotNull('completed_at')
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->count();

        $statusCounts = [
            'todo' => Task::where('status', 'todo')->count(),
            'in_progress' => Task::where('status', 'in_progress')->count(),
            'completed' => Task::where('status', 'completed')->count(),
        ];

        $taskStatusTotal = array_sum($statusCounts);

        $totalOverdue = Task::whereIn('status', [
            'todo',
            'in_progress',
        ])
            ->whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->count();

        // Monthly study sessions
        $monthlySessions = StudySession::with('course')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->orderByDesc('completed_at')
            ->get();

        $monthlyStudyMinutes = $monthlySessions
            ->sum('duration_minutes');

        $monthlySessionsCount = $monthlySessions->count();

        // Weekly study activity
        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = now()->endOfWeek(Carbon::SUNDAY);

        $weeklySessions = StudySession::whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->get();

        $weeklyMinutesByDate = $weeklySessions
            ->groupBy(function ($session) {
                return $session->completed_at->toDateString();
            })
            ->map(function ($sessions) {
                return $sessions->sum('duration_minutes');
            });

        $weeklyStudyData = collect();

        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i);

            $weeklyStudyData->push([
                'label' => $date->format('D'),
                'date' => $date->toDateString(),
                'minutes' => (int) (
                    $weeklyMinutesByDate[$date->toDateString()] ?? 0
                ),
            ]);
        }

        $maxWeeklyMinutes = max(
            1,
            $weeklyStudyData->max('minutes')
        );

        // Active semester and course statistics
        $activeSemester = Semester::where('is_active', true)
            ->first();

        $activeCourses = $activeSemester
            ? $activeSemester->courses()->orderBy('name')->get()
            : collect();

        $courseStudyData = $activeCourses
            ->map(function ($course) use ($monthlySessions) {
                return [
                    'name' => $course->name,
                    'color' => $course->color,
                    'minutes' => $monthlySessions
                        ->where('course_id', $course->id)
                        ->sum('duration_minutes'),
                ];
            })
            ->sortByDesc('minutes')
            ->values();

        // Monthly personal events
        $monthlyEventCount = CalendarEvent::whereBetween(
            'event_date',
            [
                $monthStart->toDateString(),
                $monthEnd->toDateString(),
            ]
        )->count();

        // Latest completed study sessions
        $recentSessions = $monthlySessions->take(5);

        return view('statistics.index', compact(
            'selectedMonth',
            'monthStart',
            'monthEnd',
            'monthlyIncome',
            'monthlyExpense',
            'monthlyNet',
            'expenseCategories',
            'tasksCreated',
            'monthlyCompletedTasks',
            'statusCounts',
            'taskStatusTotal',
            'totalOverdue',
            'monthlyStudyMinutes',
            'monthlySessionsCount',
            'weeklyStudyData',
            'maxWeeklyMinutes',
            'activeSemester',
            'activeCourses',
            'courseStudyData',
            'monthlyEventCount',
            'recentSessions'
        ));
    }
}
