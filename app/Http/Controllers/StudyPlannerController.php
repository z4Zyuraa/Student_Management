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
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $preferences = $request->user()->preferences()->firstOrCreate([]);

        $activeSemester = Semester::where('user_id', $userId)
            ->where('is_active', true)
            ->first();

        $courses = $activeSemester
            ? $activeSemester->courses()->where('user_id', $userId)->orderBy('name')->get()
            : collect();

        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

        $goalQuery = StudyGoal::with('course')
            ->where('user_id', $userId)
            ->whereDate('week_start', $weekStart->toDateString());

        if ($activeSemester) {
            $goalQuery->whereHas('course', function ($query) use ($activeSemester, $userId) {
                $query->where('semester_id', $activeSemester->id)
                    ->where('user_id', $userId);
            });
        } else {
            $goalQuery->whereRaw('1 = 0');
        }

        $goals = $goalQuery->get();

        $editingGoal = null;
        if ($request->filled('edit_goal')) {
            $editingGoal = StudyGoal::where('user_id', $userId)
                ->whereDate('week_start', $weekStart->toDateString())
                ->findOrFail((int) $request->query('edit_goal'));

            abort_unless($courses->contains('id', $editingGoal->course_id), 404);
        }

        $studyMinutesByCourse = StudySession::where('user_id', $userId)
            ->selectRaw('course_id, SUM(duration_minutes) as total_minutes')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd])
            ->groupBy('course_id')
            ->pluck('total_minutes', 'course_id');

        $goals->each(function ($goal) use ($studyMinutesByCourse) {
            $completedMinutes = (int) ($studyMinutesByCourse[$goal->course_id] ?? 0);
            $goal->completed_minutes = $completedMinutes;
            $goal->progress = min(
                100,
                (int) round(($completedMinutes / $goal->target_minutes) * 100)
            );
        });

        $weeklyStudyQuery = StudySession::where('user_id', $userId)
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$weekStart, $weekEnd]);

        $weeklyStudyMinutes = (clone $weeklyStudyQuery)->sum('duration_minutes');
        $weeklySessionsCount = (clone $weeklyStudyQuery)->count();

        $recentSessions = StudySession::with('course')
            ->where('user_id', $userId)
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
            'recentSessions',
            'preferences',
            'editingGoal'
        ));
    }

    public function storeGoal(Request $request)
    {
        $validated = $this->validatedGoal($request);
        $userId = $request->user()->id;
        $weekStart = now()->startOfWeek(Carbon::MONDAY)->toDateString();
        $targetMinutes = (int) round($validated['target_hours'] * 60);

        StudyGoal::updateOrCreate(
            [
                'user_id' => $userId,
                'course_id' => $validated['course_id'],
                'week_start' => $weekStart,
            ],
            ['target_minutes' => $targetMinutes]
        );

        return redirect()
            ->route('study-planner.index')
            ->with('success', 'Weekly study goal saved successfully!');
    }

    public function updateGoal(Request $request, StudyGoal $goal)
    {
        abort_unless((int) $goal->user_id === (int) $request->user()->id, 404);

        $validated = $this->validatedGoal($request);
        $weekStart = now()->startOfWeek(Carbon::MONDAY)->toDateString();

        abort_unless($goal->week_start->toDateString() === $weekStart, 404);

        $duplicate = StudyGoal::where('user_id', $request->user()->id)
            ->where('course_id', $validated['course_id'])
            ->whereDate('week_start', $weekStart)
            ->where('id', '!=', $goal->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['course_id' => 'A study goal for this course already exists this week.'])
                ->withInput();
        }

        $goal->update([
            'course_id' => $validated['course_id'],
            'target_minutes' => (int) round($validated['target_hours'] * 60),
        ]);

        return redirect()
            ->route('study-planner.index')
            ->with('success', 'Weekly study goal updated successfully!');
    }

    public function destroyGoal(Request $request, StudyGoal $goal)
    {
        abort_unless((int) $goal->user_id === (int) $request->user()->id, 404);

        $goal->delete();

        return redirect()
            ->route('study-planner.index')
            ->with('success', 'Weekly study goal deleted successfully!');
    }

    public function storeSession(Request $request)
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'course_id' => 'nullable|integer|exists:courses,id',
            'duration_minutes' => 'required|integer|min:25|max:180',
            'started_at' => 'required|date|before_or_equal:now',
            'notes' => 'nullable|string|max:255',
        ]);

        if (! empty($validated['course_id'])) {
            $activeSemester = Semester::where('user_id', $userId)
                ->where('is_active', true)
                ->first();

            $courseExists = $activeSemester && Course::where('user_id', $userId)
                ->where('semester_id', $activeSemester->id)
                ->whereKey($validated['course_id'])
                ->exists();

            if (! $courseExists) {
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

        // Prevent a client from recording more focus time than has elapsed.
        // A small tolerance accounts for the browser/server request round-trip.
        $elapsedSeconds = $startedAt->diffInSeconds(now());
        $requiredSeconds = ((int) $validated['duration_minutes'] * 60) - 5;
        if ($elapsedSeconds < $requiredSeconds) {
            return back()->withErrors([
                'duration_minutes' => 'The focus session duration is longer than the elapsed session time.',
            ]);
        }

        $request->user()->studySessions()->create([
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

    public function destroySession(Request $request, StudySession $session)
    {
        abort_unless((int) $session->user_id === (int) $request->user()->id, 404);

        $session->delete();

        return redirect()
            ->route('study-planner.index')
            ->with('success', 'Study session deleted successfully!');
    }

    private function validatedGoal(Request $request): array
    {
        $validated = $request->validate([
            'course_id' => 'required|integer|exists:courses,id',
            'target_hours' => 'required|numeric|min:0.5|max:40',
        ]);

        $userId = $request->user()->id;
        $activeSemester = Semester::where('user_id', $userId)
            ->where('is_active', true)
            ->first();

        $courseExists = $activeSemester && Course::where('user_id', $userId)
            ->where('semester_id', $activeSemester->id)
            ->whereKey($validated['course_id'])
            ->exists();

        if (! $courseExists) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'course_id' => 'Please select a course from the active semester.',
            ]);
        }

        return $validated;
    }
}
