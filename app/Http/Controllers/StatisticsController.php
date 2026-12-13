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
        $userId = $request->user()->id;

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

        // Monthly finance totals are calculated by the database instead of
        // loading every transaction row into PHP.
        $monthlyFinance = Transaction::where('user_id', $userId)
            ->whereBetween('transaction_date', [
                $monthStart->toDateString(),
                $monthEnd->toDateString(),
            ])
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS monthly_income, "
                . "COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS monthly_expense"
            )
            ->first();

        $monthlyIncome = (int) ($monthlyFinance->monthly_income ?? 0);
        $monthlyExpense = (int) ($monthlyFinance->monthly_expense ?? 0);
        $monthlyNet = $monthlyIncome - $monthlyExpense;

        $expenseCategories = Transaction::where('user_id', $userId)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [
                $monthStart->toDateString(),
                $monthEnd->toDateString(),
            ])
            ->select('category')
            ->selectRaw('SUM(amount) AS amount')
            ->groupBy('category')
            ->orderByDesc('amount')
            ->get()
            ->map(function ($row) use ($monthlyExpense) {
                $amount = (int) $row->amount;

                return [
                    'name' => $row->category,
                    'amount' => $amount,
                    'percentage' => $monthlyExpense > 0
                        ? (int) round(($amount / $monthlyExpense) * 100)
                        : 0,
                ];
            })
            ->values();

        // One conditional aggregation supplies the task status cards and
        // month/overdue counts without transferring task rows to PHP.
        $monthStartDateTime = $monthStart->copy()->startOfDay()->toDateTimeString();
        $monthEndDateTime = $monthEnd->copy()->endOfDay()->toDateTimeString();
        $nowDateTime = now()->toDateTimeString();

        $taskSummary = Task::where('user_id', $userId)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS tasks_created, "
                . "COALESCE(SUM(CASE WHEN completed_at IS NOT NULL AND completed_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS monthly_completed_tasks, "
                . "COALESCE(SUM(CASE WHEN status = 'todo' THEN 1 ELSE 0 END), 0) AS todo_count, "
                . "COALESCE(SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END), 0) AS in_progress_count, "
                . "COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_count, "
                . "COALESCE(SUM(CASE WHEN status IN ('todo', 'in_progress') AND deadline IS NOT NULL AND deadline < ? THEN 1 ELSE 0 END), 0) AS total_overdue",
                [
                    $monthStartDateTime,
                    $monthEndDateTime,
                    $monthStartDateTime,
                    $monthEndDateTime,
                    $nowDateTime,
                ]
            )
            ->first();

        $tasksCreated = (int) ($taskSummary->tasks_created ?? 0);
        $monthlyCompletedTasks = (int) ($taskSummary->monthly_completed_tasks ?? 0);
        $statusCounts = [
            'todo' => (int) ($taskSummary->todo_count ?? 0),
            'in_progress' => (int) ($taskSummary->in_progress_count ?? 0),
            'completed' => (int) ($taskSummary->completed_count ?? 0),
        ];
        $taskStatusTotal = array_sum($statusCounts);
        $totalOverdue = (int) ($taskSummary->total_overdue ?? 0);

        // Monthly study totals are aggregated in SQL. Only the latest five
        // sessions are hydrated later for the recent-session panel.
        $monthlyStudySummary = StudySession::where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->selectRaw('COALESCE(SUM(duration_minutes), 0) AS total_minutes, COUNT(*) AS sessions_count')
            ->first();

        $monthlyStudyMinutes = (int) ($monthlyStudySummary->total_minutes ?? 0);
        $monthlySessionsCount = (int) ($monthlyStudySummary->sessions_count ?? 0);

        // Weekly study activity
        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = now()->endOfWeek(Carbon::SUNDAY);

        $weeklyMinutesByDate = StudySession::where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->selectRaw('DATE(completed_at) AS study_date, SUM(duration_minutes) AS total_minutes')
            ->groupByRaw('DATE(completed_at)')
            ->pluck('total_minutes', 'study_date');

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
        $activeSemester = Semester::where('user_id', $userId)
            ->where('is_active', true)
            ->first();

        $activeCourses = $activeSemester
            ? $activeSemester->courses()->where('user_id', $userId)->orderBy('name')->get()
            : collect();

        $courseStudyMinutes = collect();

        if ($activeCourses->isNotEmpty()) {
            $courseStudyMinutes = StudySession::where('user_id', $userId)
                ->whereIn('course_id', $activeCourses->pluck('id'))
                ->whereNotNull('completed_at')
                ->whereBetween('completed_at', [$monthStart, $monthEnd])
                ->select('course_id')
                ->selectRaw('SUM(duration_minutes) AS total_minutes')
                ->groupBy('course_id')
                ->pluck('total_minutes', 'course_id');
        }

        $courseStudyData = $activeCourses
            ->map(function ($course) use ($courseStudyMinutes) {
                return [
                    'name' => $course->name,
                    'color' => $course->color,
                    'minutes' => (int) ($courseStudyMinutes[$course->id] ?? 0),
                ];
            })
            ->sortByDesc('minutes')
            ->values();

        // Monthly personal events
        $monthlyEventCount = CalendarEvent::where('user_id', $userId)
            ->whereBetween('event_date', [
                $monthStart->toDateString(),
                $monthEnd->toDateString(),
            ])->count();

        // Latest completed study sessions (bounded to five hydrated records).
        $recentSessions = StudySession::with('course')
            ->where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->orderByDesc('completed_at')
            ->limit(5)
            ->get();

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
