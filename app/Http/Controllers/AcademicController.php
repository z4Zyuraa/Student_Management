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

        return view('academic.index', compact(
            'semesters',
            'activeSemester',
            'selectedSemester'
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
}