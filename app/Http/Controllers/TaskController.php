<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Task;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $activeSemester = Semester::where('user_id', $userId)
            ->where('is_active', true)
            ->first();

        // Tasks may be connected to any course owned by this user,
        // including courses from previous semesters.
        $courses = Course::with('semester')
            ->where('user_id', $userId)
            ->orderBy('name')
            ->get();

        $selectedStatus = $request->query('status', 'all');
        if (! in_array($selectedStatus, ['all', 'todo', 'in_progress', 'completed'], true)) {
            $selectedStatus = 'all';
        }

        $search = trim((string) $request->query('search', ''));
        $tasksQuery = Task::with('course')->where('user_id', $userId);

        if ($selectedStatus !== 'all') {
            $tasksQuery->where('status', $selectedStatus);
        }

        if ($search !== '') {
            $tasksQuery->where(function ($query) use ($search) {
                $query->where('title', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        // Paginate task rows so large task histories do not all enter PHP memory.
        $tasks = $tasksQuery
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $editingTask = null;
        if ($request->filled('edit_task')) {
            $editingTask = Task::where('user_id', $userId)
                ->findOrFail((int) $request->query('edit_task'));
        }

        // Calculate task KPI cards with one conditional aggregation query.
        $taskSummary = Task::where('user_id', $userId)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status IN ('todo', 'in_progress') THEN 1 ELSE 0 END), 0) AS total_active, "
                . "COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS total_completed, "
                . "COALESCE(SUM(CASE WHEN status IN ('todo', 'in_progress') AND deadline IS NOT NULL AND deadline < ? THEN 1 ELSE 0 END), 0) AS total_overdue",
                [now()->toDateTimeString()]
            )
            ->first();

        $totalActive = (int) ($taskSummary->total_active ?? 0);
        $totalCompleted = (int) ($taskSummary->total_completed ?? 0);
        $totalOverdue = (int) ($taskSummary->total_overdue ?? 0);

        return view('tasks.index', compact(
            'tasks',
            'courses',
            'activeSemester',
            'totalActive',
            'totalCompleted',
            'totalOverdue',
            'selectedStatus',
            'search',
            'editingTask'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedTask($request);

        $request->user()->tasks()->create([
            ...$validated,
            'status' => 'todo',
        ]);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task added successfully!');
    }

    public function update(Request $request, Task $task)
    {
        abort_unless((int) $task->user_id === (int) $request->user()->id, 404);

        $validated = $this->validatedTask($request);
        $task->update($validated);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task updated successfully!');
    }

    public function updateStatus(Request $request, Task $task)
    {
        abort_unless((int) $task->user_id === (int) $request->user()->id, 404);

        $validated = $request->validate([
            'status' => 'required|in:todo,in_progress,completed',
        ]);

        $task->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
        ]);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task status updated successfully!');
    }

    public function destroy(Request $request, Task $task)
    {
        abort_unless((int) $task->user_id === (int) $request->user()->id, 404);

        $task->delete();

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task deleted successfully!');
    }

    private function validatedTask(Request $request): array
    {
        $validated = $request->validate([
            'course_id' => [
                'nullable',
                'integer',
                Rule::exists('courses', 'id')->where('user_id', $request->user()->id),
            ],
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'deadline' => 'nullable|date',
            'priority' => 'required|in:low,normal,high',
        ]);

        $validated['course_id'] = $validated['course_id'] ?? null;
        $validated['description'] = $validated['description'] ?? null;
        $validated['deadline'] = $validated['deadline'] ?? null;

        return $validated;
    }
}
