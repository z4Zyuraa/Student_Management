<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Semester;
use App\Models\StudyGoal;
use App\Models\StudySession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StudyPlannerController extends Controller
{
    // Menampilkan halaman Study Planner
    public function index()
    {
        $activeSemester = Semester::where('is_active', true)
            ->first();

        $courses = $activeSemester
            ? $activeSemester->courses()->orderBy('name')->get()
            : collect();

        // Mengambil rentang minggu berjalan
        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

        // Mengambil target belajar minggu ini
        $goalQuery = StudyGoal::with('course')
            ->whereDate('week_start', $weekStart->toDateString());

        if ($activeSemester) {
            $goalQuery->whereHas('course', function ($query) use ($activeSemester) {
                $query->where('semester_id', $activeSemester->id);
            });
        } else {
            $goalQuery->whereRaw('1 = 0');
        }

        $goals = $goalQuery->get();

        // Menghitung waktu belajar setiap mata kuliah
        $studyMinutesByCourse = StudySession::selectRaw(
            'course_id, SUM(duration_minutes) as total_minutes'
        )
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->groupBy('course_id')
            ->pluck('total_minutes', 'course_id');

        // Menghitung progress target belajar
        $goals->each(function ($goal) use ($studyMinutesByCourse) {
            $completedMinutes = (int) (
                $studyMinutesByCourse[$goal->course_id] ?? 0
            );

            $goal->completed_minutes = $completedMinutes;

            $goal->progress = min(
                100,
                (int) round(
                    ($completedMinutes / $goal->target_minutes) * 100
                )
            );
        });

        // Statistik belajar minggu ini
        $weeklyStudyMinutes = StudySession::whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->sum('duration_minutes');

        $weeklySessionsCount = StudySession::whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->count();

        // Riwayat sesi belajar
        $recentSessions = StudySession::with('course')
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->take(8)
            ->get();

        return view('study.index', compact(
            'activeSemester',
            'courses',
            'weekStart',
            'weekEnd',
            'goals',
            'weeklyStudyMinutes',
            'weeklySessionsCount',
            'recentSessions'
        ));
    }

    // Menambahkan atau memperbarui target mingguan
    public function storeGoal(Request $request)
    {
        $validated = $request->validate([
            'course_id' => 'required|integer|exists:courses,id',
            'target_hours' => 'required|numeric|min:0.5|max:40',
        ]);

        $activeSemester = Semester::where('is_active', true)->first();

        $courseExists = $activeSemester && Course::whereKey(
            $validated['course_id']
        )
            ->where('semester_id', $activeSemester->id)
            ->exists();

        if (!$courseExists) {
            return back()->withErrors([
                'course_id' => 'Please select a course from the active semester.',
            ])->withInput();
        }

        $weekStart = now()->startOfWeek(Carbon::MONDAY)->toDateString();

        $targetMinutes = (int) round(
            $validated['target_hours'] * 60
        );

        StudyGoal::updateOrCreate(
            [
                'course_id' => $validated['course_id'],
                'week_start' => $weekStart,
            ],
            [
                'target_minutes' => $targetMinutes,
            ]
        );

        return redirect()
            ->route('study-planner.index')
            ->with('success', 'Weekly study goal saved successfully!');
    }

    // Menyimpan sesi fokus yang telah selesai
    public function storeSession(Request $request)
    {
        $validated = $request->validate([
            'course_id' => 'nullable|integer|exists:courses,id',
            'duration_minutes' => 'required|integer|min:25|max:180',
            'started_at' => 'required|date|before_or_equal:now',
            'notes' => 'nullable|string|max:255',
        ]);

        if (!empty($validated['course_id'])) {
            $activeSemester = Semester::where('is_active', true)
                ->first();

            $courseExists = $activeSemester && Course::whereKey(
                $validated['course_id']
            )
                ->where('semester_id', $activeSemester->id)
                ->exists();

            if (!$courseExists) {
                return back()->withErrors([
                    'course_id' => 'Please select a course from the active semester.',
                ])->withInput();
            }
        }

        $startedAt = Carbon::parse($validated['started_at']);

        if ($startedAt->lt(now()->subHours(4))) {
            return back()->withErrors([
                'started_at' => 'The focus session start time is invalid.',
            ]);
        }

        StudySession::create([
            'course_id' => $validated['course_id'] ?? null,
            'duration_minutes' => $validated['duration_minutes'],
            'started_at' => $startedAt,
            'completed_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('study-planner.index')
            ->with('success', 'Focus session saved successfully!');
    }
}
