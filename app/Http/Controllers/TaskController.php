<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Semester;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    // Menampilkan halaman Tasks
    public function index(Request $request)
    {
        $activeSemester = Semester::where('is_active', true)->first();

        $courses = $activeSemester
            ? $activeSemester->courses()->orderBy('name')->get()
            : collect();

        $selectedStatus = $request->query('status', 'all');

        if (!in_array($selectedStatus, ['all', 'todo', 'in_progress', 'completed'], true)) {
            $selectedStatus = 'all';
        }

        $tasksQuery = Task::with('course');

        if ($selectedStatus !== 'all') {
            $tasksQuery->where('status', $selectedStatus);
        }

        $tasks = $tasksQuery
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderBy('deadline')
            ->orderByDesc('id')
            ->get();

        $totalActive = Task::whereIn('status', [
            'todo',
            'in_progress'
        ])->count();

        $totalCompleted = Task::where('status', 'completed')
            ->count();

        $totalOverdue = Task::whereIn('status', [
            'todo',
            'in_progress'
        ])
            ->whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->count();

        return view('tasks.index', compact(
            'tasks',
            'courses',
            'activeSemester',
            'totalActive',
            'totalCompleted',
            'totalOverdue',
            'selectedStatus'
        ));
    }

    // Menambahkan tugas baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_id' => 'nullable|integer|exists:courses,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'deadline' => 'nullable|date',
            'priority' => 'required|in:low,normal,high',
        ]);

        // Pastikan mata kuliah berasal dari semester aktif
        if (!empty($validated['course_id'])) {

            $activeSemester = Semester::where('is_active', true)
                ->first();

            $validCourse = $activeSemester && Course::whereKey(
                $validated['course_id']
            )
                ->where('semester_id', $activeSemester->id)
                ->exists();

            if (!$validCourse) {
                return back()
                    ->withErrors([
                        'course_id' => 'Please select a course from the active semester.',
                    ])
                    ->withInput();
            }
        }

        Task::create([
            ...$validated,
            'status' => 'todo',
        ]);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task added successfully!');
    }

    // Mengubah status tugas
    public function updateStatus(Request $request, Task $task)
    {
        $validated = $request->validate([
            'status' => 'required|in:todo,in_progress,completed',
        ]);

        $task->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed'
                ? now()
                : null,
        ]);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task status updated successfully!');
    }
}
