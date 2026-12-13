<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Semester;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $month = $request->query('month');

        try {
            $currentDate = $month
                ? Carbon::createFromFormat('Y-m', $month)->startOfMonth()
                : now()->startOfMonth();
        } catch (\Exception) {
            $currentDate = now()->startOfMonth();
        }

        $startDate = $currentDate->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $endDate = $currentDate->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $activeSemester = Semester::where('user_id', $userId)
            ->where('is_active', true)
            ->first();

        $personalEvents = CalendarEvent::where('user_id', $userId)
            ->whereBetween('event_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        $tasks = Task::with('course')
            ->where('user_id', $userId)
            ->whereIn('status', ['todo', 'in_progress'])
            ->whereNotNull('deadline')
            ->whereBetween('deadline', [$startDate, $endDate])
            ->get();

        $courses = $activeSemester
            ? $activeSemester->courses()
                ->where('user_id', $userId)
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

        $calendarEvents = collect();

        foreach ($personalEvents as $event) {
            $calendarEvents->push([
                'id' => $event->id,
                'date' => $event->event_date->toDateString(),
                'title' => $event->title,
                'description' => $event->description,
                'type' => $event->type,
                'color' => $event->color,
                'start_time' => $event->start_time,
                'end_time' => $event->end_time,
                'is_all_day' => $event->is_all_day,
                'source' => 'personal',
            ]);
        }

        foreach ($tasks as $task) {
            $calendarEvents->push([
                'date' => $task->deadline->toDateString(),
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
        $selectedDate = $request->query('date')
            ? Carbon::parse($request->query('date'))
            : now();

        if ($selectedDate->lt($startDate) || $selectedDate->gt($endDate)) {
            $selectedDate = $currentDate->copy();
        }

        $selectedEvents = $groupedEvents->get($selectedDate->toDateString(), collect());
        $editingEvent = null;

        if ($request->filled('edit_event')) {
            $editingEvent = CalendarEvent::where('user_id', $userId)
                ->findOrFail((int) $request->query('edit_event'));
            $selectedDate = Carbon::parse($editingEvent->event_date);
        }

        $selectedEvents = $groupedEvents->get($selectedDate->toDateString(), collect());

        return view('calendar.index', compact(
            'currentDate',
            'startDate',
            'endDate',
            'groupedEvents',
            'selectedDate',
            'selectedEvents',
            'activeSemester',
            'editingEvent'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedEvent($request);
        $request->user()->calendarEvents()->create($validated);

        return $this->redirectToEventDate($validated['event_date'], 'Event added successfully!');
    }

    public function update(Request $request, CalendarEvent $event)
    {
        abort_unless((int) $event->user_id === (int) $request->user()->id, 404);

        $validated = $this->validatedEvent($request);
        $event->update($validated);

        return $this->redirectToEventDate($validated['event_date'], 'Event updated successfully!');
    }

    public function destroy(Request $request, CalendarEvent $event)
    {
        abort_unless((int) $event->user_id === (int) $request->user()->id, 404);

        $eventDate = Carbon::parse($event->event_date)->toDateString();
        $event->delete();

        return $this->redirectToEventDate($eventDate, 'Event deleted successfully!');
    }

    private function validatedEvent(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'event_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'type' => 'required|in:personal,exam,organization,other',
            'location' => 'nullable|string|max:255',
            'color' => 'required|regex:/^#[0-9A-Fa-f]{6}$/',
            'is_all_day' => 'nullable|boolean',
        ]);

        $validated['is_all_day'] = $request->boolean('is_all_day');

        if ($validated['is_all_day']) {
            $validated['start_time'] = null;
            $validated['end_time'] = null;
        } elseif (
            ! empty($validated['start_time']) &&
            ! empty($validated['end_time']) &&
            $validated['end_time'] <= $validated['start_time']
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'end_time' => 'End time must be after start time.',
            ]);
        }

        $validated['description'] = $validated['description'] ?? null;
        $validated['location'] = $validated['location'] ?? null;

        return $validated;
    }

    private function redirectToEventDate(string $date, string $message)
    {
        return redirect()
            ->route('calendar.index', [
                'month' => Carbon::parse($date)->format('Y-m'),
                'date' => $date,
            ])
            ->with('success', $message);
    }
}
