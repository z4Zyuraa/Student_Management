<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Semester;
use Illuminate\Http\Request;

class AcademicController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $semesters = Semester::where('user_id', $userId)
            ->with(['courses' => function ($query) use ($userId) {
                $query->where('user_id', $userId);
            }])
            ->orderByDesc('academic_year')
            ->get();

        $activeSemester = $semesters->firstWhere('is_active', true);
        $selectedSemester = null;

        if ($request->filled('semester')) {
            $selectedSemester = $semesters->firstWhere(
                'id',
                (int) $request->query('semester')
            );
        }

        $selectedSemester ??= $activeSemester ?? $semesters->first();

        $editingCourse = null;
        if ($selectedSemester && $request->filled('edit_course')) {
            $editingCourse = $selectedSemester->courses->firstWhere(
                'id',
                (int) $request->query('edit_course')
            );
        }

        $editingSemester = null;
        if ($request->filled('edit_semester')) {
            $editingSemester = $semesters->firstWhere(
                'id',
                (int) $request->query('edit_semester')
            );
        }

        return view('academic.index', compact(
            'semesters',
            'activeSemester',
            'selectedSemester',
            'editingCourse',
            'editingSemester'
        ));
    }

    public function storeSemester(Request $request)
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'term' => 'required|in:Ganjil,Genap,Antara',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
        ]);

        $duplicate = Semester::where('user_id', $userId)
            ->where('academic_year', $validated['academic_year'])
            ->where('term', $validated['term'])
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['term' => 'Semester tersebut sudah terdaftar.'])
                ->withInput();
        }

        $makeActive = !Semester::where('user_id', $userId)->exists()
            || $request->boolean('is_active');

        if ($makeActive) {
            Semester::where('user_id', $userId)->update(['is_active' => false]);
        }

        $semester = Semester::create([
            ...$validated,
            'user_id' => $userId,
            'is_active' => $makeActive,
        ]);

        return redirect()
            ->route('academic.index', ['semester' => $semester->id])
            ->with('success', 'Semester berhasil ditambahkan!');
    }

    public function updateSemester(Request $request, Semester $semester)
    {
        $userId = $request->user()->id;
        abort_unless((int) $semester->user_id === (int) $userId, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'term' => 'required|in:Ganjil,Genap,Antara',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
        ]);

        $duplicate = Semester::where('user_id', $userId)
            ->where('academic_year', $validated['academic_year'])
            ->where('term', $validated['term'])
            ->where('id', '!=', $semester->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors([
                    'academic_year' => 'Semester dengan tahun akademik dan periode tersebut sudah terdaftar.',
                ])
                ->withInput();
        }

        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['is_active']) {
            Semester::where('user_id', $userId)
                ->where('id', '!=', $semester->id)
                ->update(['is_active' => false]);
        }

        $semester->update($validated);

        return redirect()
            ->route('academic.index', ['semester' => $semester->id])
            ->with('success', 'Semester berhasil diperbarui!');
    }

    public function destroySemester(Request $request, Semester $semester)
    {
        $userId = $request->user()->id;
        abort_unless((int) $semester->user_id === (int) $userId, 404);

        $wasActive = $semester->is_active;
        $semester->delete();

        if ($wasActive) {
            $nextSemester = Semester::where('user_id', $userId)
                ->orderByDesc('academic_year')
                ->orderByDesc('id')
                ->first();

            if ($nextSemester) {
                $nextSemester->update(['is_active' => true]);
            }
        }

        $activeSemester = Semester::where('user_id', $userId)
            ->where('is_active', true)
            ->first();

        if ($activeSemester) {
            return redirect()
                ->route('academic.index', ['semester' => $activeSemester->id])
                ->with('success', 'Semester berhasil dihapus!');
        }

        return redirect()
            ->route('academic.index')
            ->with('success', 'Semester berhasil dihapus!');
    }

    public function activateSemester(Request $request, Semester $semester)
    {
        $userId = $request->user()->id;
        abort_unless((int) $semester->user_id === (int) $userId, 404);

        Semester::where('user_id', $userId)->update(['is_active' => false]);
        $semester->update(['is_active' => true]);

        return redirect()
            ->route('academic.index', ['semester' => $semester->id])
            ->with('success', 'Semester aktif berhasil diubah!');
    }

    public function storeCourse(Request $request)
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'semester_id' => 'required|integer|exists:semesters,id',
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:30',
            'sks' => 'required|integer|min:1|max:8',
            'lecturer' => 'nullable|string|max:255',
            'day_of_week' => 'nullable|required_with:start_time,end_time|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'start_time' => 'nullable|required_with:day_of_week,end_time|date_format:H:i',
            'end_time' => 'nullable|required_with:day_of_week,start_time|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:100',
            'color' => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $semester = Semester::where('user_id', $userId)
            ->findOrFail($validated['semester_id']);

        $this->ensureNoScheduleOverlap($validated, $userId, $semester->id);

        $validated['color'] = $validated['color'] ?? '#786BF6';
        $course = $semester->courses()->create([
            ...$validated,
            'user_id' => $userId,
        ]);

        return redirect()
            ->route('academic.index', ['semester' => $course->semester_id])
            ->with('success', 'Mata kuliah berhasil ditambahkan!');
    }

    public function updateCourse(Request $request, Course $course)
    {
        abort_unless((int) $course->user_id === (int) $request->user()->id, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:30',
            'sks' => 'required|integer|min:1|max:8',
            'lecturer' => 'nullable|string|max:255',
            'day_of_week' => 'nullable|required_with:start_time,end_time|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            'start_time' => 'nullable|required_with:day_of_week,end_time|date_format:H:i',
            'end_time' => 'nullable|required_with:day_of_week,start_time|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:100',
            'color' => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $this->ensureNoScheduleOverlap($validated, $course->user_id, $course->semester_id, $course->id);

        $validated['color'] = $validated['color'] ?? $course->color ?? '#786BF6';
        $course->update($validated);

        return redirect()
            ->route('academic.index', ['semester' => $course->semester_id])
            ->with('success', 'Mata kuliah berhasil diperbarui!');
    }

    public function destroyCourse(Request $request, Course $course)
    {
        abort_unless((int) $course->user_id === (int) $request->user()->id, 404);

        $semesterId = $course->semester_id;
        $course->delete();

        return redirect()
            ->route('academic.index', ['semester' => $semesterId])
            ->with('success', 'Mata kuliah berhasil dihapus!');
    }

    private function ensureNoScheduleOverlap(array $validated, int $userId, int $semesterId, ?int $ignoreCourseId = null): void
    {
        if (empty($validated['day_of_week']) || empty($validated['start_time']) || empty($validated['end_time'])) {
            return;
        }

        $overlapQuery = Course::where('user_id', $userId)
            ->where('semester_id', $semesterId)
            ->where('day_of_week', $validated['day_of_week'])
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where('start_time', '<', $validated['end_time'])
            ->where('end_time', '>', $validated['start_time']);

        if ($ignoreCourseId !== null) {
            $overlapQuery->where('id', '!=', $ignoreCourseId);
        }

        if ($overlapQuery->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'start_time' => 'This course overlaps with another class in the same semester.',
            ]);
        }
    }
}
