<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Semester;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

class NotificationCenterService
{
    private const TIMEZONE = 'Asia/Jakarta';
    private const SYNC_INTERVAL_SECONDS = 60;

    /**
     * Throttle background reminder synchronization triggered by the shared
     * layout. The notification history page still calls syncForUser()
     * directly so users can request an immediate refresh.
     */
    public function syncIfDueForUser(User $user): void
    {
        $cacheKey = $this->syncCacheKey($user);

        if (!Cache::add($cacheKey, true, self::SYNC_INTERVAL_SECONDS)) {
            return;
        }

        try {
            $this->syncForUser($user);
        } catch (Throwable $exception) {
            Cache::forget($cacheKey);

            throw $exception;
        }
    }

    /**
     * Return the small active reminder list used by the shared header.
     * This performs read-only queries and never rebuilds source reminders.
     */
    public function headerNotifications(User $user): Collection
    {
        return UserNotification::where('user_id', $user->id)
            ->where('is_active', true)
            ->orderByRaw('CASE WHEN is_overdue = 1 THEN 0 ELSE 1 END')
            ->orderBy('scheduled_at')
            ->limit(8)
            ->get();
    }

    private function syncCacheKey(User $user): string
    {
        return 'notification-center:last-sync:user:' . $user->id;
    }

    /**
     * Rebuild the currently relevant reminders for one user while preserving
     * each notification's read state. The source key makes this operation
     * idempotent, so opening several pages does not create duplicates.
     */
    public function syncForUser(User $user): Collection
    {
        $now = Carbon::now(self::TIMEZONE);
        $endDate = $now->copy()->addDays(7)->endOfDay();
        $preferences = $user->preferences;

        $showTasks = $preferences?->notify_tasks ?? true;
        $showClasses = $preferences?->notify_classes ?? true;
        $showEvents = $preferences?->notify_events ?? true;

        $candidates = collect();

        if ($showTasks) {
            $tasks = Task::with('course')
                ->where('user_id', $user->id)
                ->whereIn('status', ['todo', 'in_progress'])
                ->whereNotNull('deadline')
                ->where('deadline', '<=', $endDate->toDateTimeString())
                ->orderBy('deadline')
                ->get();

            foreach ($tasks as $task) {
                $deadline = Carbon::parse($task->getRawOriginal('deadline'), self::TIMEZONE);
                $isOverdue = $deadline->lt($now);

                $candidates->push([
                    'source_key' => 'task:' . $task->id,
                    'source_type' => 'task',
                    'source_id' => $task->id,
                    'type' => 'task',
                    'type_label' => $isOverdue ? __('Overdue task') : __('Task deadline'),
                    'title' => $task->title,
                    'description' => $task->course?->name ?: __('Personal task'),
                    'scheduled_at' => $deadline,
                    'target_url' => route('tasks.index', [], false),
                    'is_overdue' => $isOverdue,
                ]);
            }
        }

        if ($showEvents) {
            $events = CalendarEvent::where('user_id', $user->id)
                ->whereBetween('event_date', [
                    $now->toDateString(),
                    $endDate->toDateString(),
                ])
                ->orderBy('event_date')
                ->orderBy('start_time')
                ->get();

            $eventLabels = [
                'personal' => __('Personal agenda'),
                'exam' => __('Exam'),
                'organization' => __('Organization'),
                'other' => __('Calendar event'),
            ];

            foreach ($events as $event) {
                $eventDate = Carbon::parse($event->getRawOriginal('event_date'), self::TIMEZONE);
                $eventTime = $event->start_time ?: '00:00:00';
                $eventAt = Carbon::parse(
                    $eventDate->toDateString() . ' ' . $eventTime,
                    self::TIMEZONE
                );

                if (!$event->is_all_day && $event->start_time && $eventAt->lt($now)) {
                    continue;
                }

                $description = $event->location
                    ?: ($event->description ?: __('Plant3ra agenda'));

                $candidates->push([
                    'source_key' => 'event:' . $event->id,
                    'source_type' => 'event',
                    'source_id' => $event->id,
                    'type' => 'event',
                    'type_label' => $eventLabels[$event->type] ?? __('Calendar event'),
                    'title' => $event->title,
                    'description' => $description,
                    'scheduled_at' => $eventAt,
                    'target_url' => route('calendar.index', [
                        'month' => $eventDate->format('Y-m'),
                        'date' => $eventDate->toDateString(),
                    ], false),
                    'is_overdue' => false,
                ]);
            }
        }

        if ($showClasses) {
            $activeSemester = Semester::where('user_id', $user->id)
                ->where('is_active', true)
                ->with(['courses' => function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                }])
                ->first();

            if ($activeSemester) {
                $dayNames = [
                    1 => 'Senin',
                    2 => 'Selasa',
                    3 => 'Rabu',
                    4 => 'Kamis',
                    5 => 'Jumat',
                    6 => 'Sabtu',
                    0 => 'Minggu',
                ];

                for ($dayOffset = 0; $dayOffset <= 7; $dayOffset++) {
                    $classDate = $now->copy()->startOfDay()->addDays($dayOffset);

                    if (
                        $activeSemester->start_date &&
                        $classDate->toDateString() < $activeSemester->start_date->format('Y-m-d')
                    ) {
                        continue;
                    }

                    if (
                        $activeSemester->end_date &&
                        $classDate->toDateString() > $activeSemester->end_date->format('Y-m-d')
                    ) {
                        continue;
                    }

                    $dayName = $dayNames[$classDate->dayOfWeek];

                    foreach ($activeSemester->courses as $course) {
                        if ($course->day_of_week !== $dayName || !$course->start_time) {
                            continue;
                        }

                        $classStart = Carbon::parse(
                            $classDate->toDateString() . ' ' . $course->start_time,
                            self::TIMEZONE
                        );

                        if ($classStart->lt($now)) {
                            continue;
                        }

                        $description = $course->room
                            ? __('Room :room', ['room' => $course->room])
                            : __('Active semester class schedule');

                        $candidates->push([
                            'source_key' => 'class:' . $course->id . ':' . $classDate->toDateString(),
                            'source_type' => 'class',
                            'source_id' => $course->id,
                            'type' => 'class',
                            'type_label' => __('Class schedule'),
                            'title' => $course->name,
                            'description' => $description,
                            'scheduled_at' => $classStart,
                            'target_url' => route('calendar.index', [
                                'month' => $classDate->format('Y-m'),
                                'date' => $classDate->toDateString(),
                            ], false),
                            'is_overdue' => false,
                        ]);
                    }
                }
            }
        }

        $activeKeys = [];

        foreach ($candidates as $candidate) {
            $activeKeys[] = $candidate['source_key'];

            $notification = UserNotification::firstOrNew([
                'user_id' => $user->id,
                'source_key' => $candidate['source_key'],
            ]);

            $wasActive = $notification->exists && $notification->is_active;

            $notification->fill([
                ...$candidate,
                'is_active' => true,
            ]);

            // A reminder that becomes active again after being completed,
            // moved outside the reminder window, or disabled is unread again.
            if (!$wasActive) {
                $notification->read_at = null;
            }

            $notification->save();
        }

        $staleNotifications = UserNotification::where('user_id', $user->id)
            ->where('is_active', true);

        if ($activeKeys !== []) {
            $staleNotifications->whereNotIn('source_key', $activeKeys);
        }

        $staleNotifications->update(['is_active' => false]);

        $notifications = $this->headerNotifications($user);

        // Direct calls (such as the notification history page) also establish
        // the cooldown so the shared layout will not immediately sync again.
        Cache::put(
            $this->syncCacheKey($user),
            true,
            self::SYNC_INTERVAL_SECONDS
        );

        return $notifications;
    }

    public function unreadCount(User $user, bool $activeOnly = true): int
    {
        $query = UserNotification::where('user_id', $user->id)
            ->whereNull('read_at');

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->count();
    }
}
