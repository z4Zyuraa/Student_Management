<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Task;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CalendarController extends Controller
{
    // Menampilkan kalender
    public function index(Request $request)
    {
        $month = $request->query('month');

        try {
            $currentDate = $month
                ? Carbon::createFromFormat('Y-m', $month)->startOfMonth()
                : now()->startOfMonth();
        } catch (\Exception $e) {
            $currentDate = now()->startOfMonth();
        }

        $startDate = $currentDate->copy()->startOfMonth()
            ->startOfWeek(Carbon::MONDAY);

        $endDate = $currentDate->copy()->endOfMonth()
            ->endOfWeek(Carbon::SUNDAY);

        $activeSemester = Semester::where('is_active', true)
            ->first();

        // Agenda pribadi
        $personalEvents = CalendarEvent::whereBetween(
            'event_date',
            [$startDate->toDateString(), $endDate->toDateString()]
        )->get();

        // Deadline tugas yang belum selesai
        $tasks = Task::with('course')
            ->whereIn('status', ['todo', 'in_progress'])
            ->whereNotNull('deadline')
            ->whereBetween('deadline', [$startDate, $endDate])
            ->get();

        // Jadwal kuliah semester aktif
        $courses = $activeSemester
            ? $activeSemester->courses()
                ->whereNotNull('day_of_week')
                ->get()
            : collect();

        $days = [
            'Senin' => 1,
            'Selasa' => 2,
            'Rabu' => 3,
            'Kamis' => 4,
            'Jumat' => 5,
            'Sabtu' => 6,
            'Minggu' => 0,
        ];

        // Mengelompokkan semua agenda berdasarkan tanggal
        $calendarEvents = collect();

        foreach ($personalEvents as $event) {
            $date = $event->event_date->toDateString();

            $calendarEvents->push([
                'id' => $event->id,
                'date' => $date,
                'title' => $event->title,
                'type' => $event->type,
                'color' => $event->color,
                'start_time' => $event->start_time,
                'end_time' => $event->end_time,
                'is_all_day' => $event->is_all_day,
                'source' => 'personal',
            ]);
        }

        foreach ($tasks as $task) {
            $date = $task->deadline->toDateString();

            $calendarEvents->push([
                'date' => $date,
                'title' => $task->title,
                'type' => 'task',
                'color' => '#EFA250',
                'start_time' => $task->deadline->format('H:i:s'),
                'end_time' => null,
                'is_all_day' => false,
                'source' => 'task',
                'course' => $task->course?->name,
            ]);
        }

        foreach ($courses as $course) {
            $dayNumber = $days[$course->day_of_week] ?? null;

            if ($dayNumber === null) {
                continue;
            }

            $date = $startDate->copy();

            while ($date->lte($endDate)) {
                if ($date->dayOfWeek === $dayNumber) {
                    $calendarEvents->push([
                        'date' => $date->toDateString(),
                        'title' => $course->name,
                        'type' => 'class',
                        'color' => $course->color,
                        'start_time' => $course->start_time,
                        'end_time' => $course->end_time,
                        'is_all_day' => false,
                        'source' => 'course',
                        'course' => $course->name,
                    ]);
                }

                $date->addDay();
            }
        }

        $groupedEvents = $calendarEvents->groupBy('date');

        // Agenda pada tanggal yang dipilih
        $selectedDate = $request->query('date')
            ? Carbon::parse($request->query('date'))
            : now();

        if (
            $selectedDate->lt($startDate) ||
            $selectedDate->gt($endDate)
        ) {
            $selectedDate = $currentDate->copy();
        }

        $selectedEvents = $groupedEvents->get(
            $selectedDate->toDateString(),
            collect()
        );

        return view('calendar.index', compact(
            'currentDate',
            'startDate',
            'endDate',
            'groupedEvents',
            'selectedDate',
            'selectedEvents',
            'activeSemester'
        ));
    }

    // Menambahkan agenda pribadi
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'event_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'type' => 'required|in:personal,exam,organization,other',
            'location' => 'nullable|string|max:255',
            'color' => [
                'required',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
            'is_all_day' => 'nullable|boolean',
        ]);

        if (
            !empty($validated['start_time']) &&
            !empty($validated['end_time']) &&
            $validated['end_time'] <= $validated['start_time']
        ) {
            return back()->withErrors([
                'end_time' => 'End time must be after start time.',
            ])->withInput();
        }

        $validated['is_all_day'] = $request->boolean('is_all_day');

        CalendarEvent::create($validated);

        return redirect()
            ->route('calendar.index', [
                'month' => Carbon::parse(
                    $validated['event_date']
                )->format('Y-m'),
                'date' => $validated['event_date'],
            ])
            ->with('success', 'Event added successfully!');
    }

    // Menghapus agenda pribadi
    public function destroy(CalendarEvent $event)
    {
        $eventDate = Carbon::parse($event->event_date)->toDateString();
        $month = Carbon::parse($event->event_date)->format('Y-m');

        $event->delete();

        return redirect()
            ->route('calendar.index', [
                'month' => $month,
                'date' => $eventDate,
            ])
            ->with('success', 'Event deleted successfully!');
    }
}
