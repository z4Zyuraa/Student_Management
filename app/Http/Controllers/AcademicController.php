<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Semester;
use Illuminate\Http\Request;

class AcademicController extends Controller
{
    // Menampilkan halaman Academic
    public function index(Request $request)
    {
        $semesters = Semester::with('courses')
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

        if (!$selectedSemester) {
            $selectedSemester = $activeSemester ?? $semesters->first();
        }
        // Mengambil mata kuliah yang akan diedit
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

    // Menambahkan semester baru
    public function storeSemester(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'academic_year' => [
                'required',
                'regex:/^\d{4}\/\d{4}$/',
            ],
            'term' => 'required|in:Ganjil,Genap,Antara',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
        ]);

        $duplicate = Semester::where(
            'academic_year',
            $validated['academic_year']
        )
            ->where('term', $validated['term'])
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors([
                    'term' => 'Semester tersebut sudah terdaftar.',
                ])
                ->withInput();
        }

        $makeActive = !Semester::exists()
            || $request->boolean('is_active');

        if ($makeActive) {
            Semester::query()->update([
                'is_active' => false,
            ]);
        }

        $semester = Semester::create([
            ...$validated,
            'is_active' => $makeActive,
        ]);

        return redirect()
            ->route('academic.index', [
                'semester' => $semester->id,
            ])
            ->with('success', 'Semester berhasil ditambahkan!');
    }

    public function updateSemester(Request $request, Semester $semester)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'academic_year' => [
                'required',
                'regex:/^\d{4}\/\d{4}$/',
            ],
            'term' => 'required|in:Ganjil,Genap,Antara',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
        ]);

        $duplicateSemester = Semester::where(
            'academic_year',
            $validated['academic_year']
        )
            ->where('term', $validated['term'])
            ->where('id', '!=', $semester->id)
            ->exists();

        if ($duplicateSemester) {
            return back()
                ->withErrors([
                    'academic_year' => 'Semester dengan tahun akademik dan periode tersebut sudah terdaftar.',
                ])
                ->withInput();
        }

        $validated['is_active'] = $request->boolean('is_active');

        if ($validated['is_active']) {
            Semester::where('id', '!=', $semester->id)
                ->update(['is_active' => false]);
        }

        $semester->update($validated);

        return redirect()
            ->route('academic.index', ['semester' => $semester->id])
            ->with('success', 'Semester berhasil diperbarui!');
    }

    public function destroySemester(Semester $semester)
    {
        $wasActive = $semester->is_active;

        // Hapus semester beserta data terkait sesuai aturan foreign key.
        $semester->delete();

        // Jika semester yang dihapus adalah semester aktif,
        // aktifkan semester lain yang paling baru.
        if ($wasActive) {
            $nextSemester = Semester::orderByDesc('academic_year')
                ->orderByDesc('id')
                ->first();

            if ($nextSemester) {
                $nextSemester->update([
                    'is_active' => true
                ]);
            }
        }

        $activeSemester = Semester::where('is_active', true)->first();

        if ($activeSemester) {
            return redirect()
                ->route('academic.index', [
                    'semester' => $activeSemester->id
                ])
                ->with('success', 'Semester berhasil dihapus!');
        }

        return redirect()
            ->route('academic.index')
            ->with('success', 'Semester berhasil dihapus!');
    }

    // Mengaktifkan semester yang dipilih
    public function activateSemester(Semester $semester)
    {
        Semester::query()->update([
            'is_active' => false,
        ]);

        $semester->update([
            'is_active' => true,
        ]);

        return redirect()
            ->route('academic.index', [
                'semester' => $semester->id,
            ])
            ->with('success', 'Semester aktif berhasil diubah!');
    }

    // Menambahkan mata kuliah
    public function storeCourse(Request $request)
    {
        $validated = $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:30',
            'sks' => 'required|integer|min:1|max:8',
            'lecturer' => 'nullable|string|max:255',
            'day_of_week' => [
                'nullable',
                'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            ],
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'room' => 'nullable|string|max:100',
            'color' => [
                'nullable',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
        ]);

        $validated['color'] = $validated['color'] ?? '#786BF6';

        $course = Course::create($validated);

        return redirect()
            ->route('academic.index', [
                'semester' => $course->semester_id,
            ])
            ->with('success', 'Mata kuliah berhasil ditambahkan!');
    }

    // Mengubah data mata kuliah
    public function updateCourse(Request $request, Course $course)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:30',
            'sks' => 'required|integer|min:1|max:8',
            'lecturer' => 'nullable|string|max:255',
            'day_of_week' => [
                'nullable',
                'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu',
            ],
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'room' => 'nullable|string|max:100',
            'color' => [
                'nullable',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
        ]);

        $validated['color'] = $validated['color'] ?? $course->color ?? '#786BF6';

        $course->update($validated);

        return redirect()
            ->route('academic.index', [
                'semester' => $course->semester_id,
            ])
            ->with('success', 'Mata kuliah berhasil diperbarui!');
    }

    public function destroyCourse(Course $course)
    {
        $semesterId = $course->semester_id;

        $course->delete();

        return redirect()
            ->route('academic.index', ['semester' => $semesterId])
            ->with('success', 'Mata kuliah berhasil dihapus!');
    }
}