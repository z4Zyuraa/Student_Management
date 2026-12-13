<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\NotificationCenterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_notification_history(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_due_task_reminder_is_saved_for_the_current_user(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Submit database assignment',
            'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Submit database assignment');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->id,
            'source_key' => 'task:' . $task->id,
            'type' => 'task',
            'is_active' => 1,
        ]);
    }

    public function test_refreshing_notification_center_does_not_create_duplicates(): void
    {
        $user = User::factory()->create();
        $user->tasks()->create([
            'title' => 'Read chapter',
            'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
            'priority' => 'low',
            'status' => 'todo',
        ]);

        $service = app(NotificationCenterService::class);
        $service->syncForUser($user);
        $service->syncForUser($user);

        $this->assertDatabaseCount('user_notifications', 1);
    }

    public function test_notifications_follow_the_users_notification_preferences(): void
    {
        $user = User::factory()->create();
        $user->preferences()->create([
            'notify_tasks' => false,
            'notify_classes' => true,
            'notify_events' => true,
        ]);
        $user->tasks()->create([
            'title' => 'Disabled task reminder',
            'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $this->actingAs($user)->get(route('notifications.index'))->assertOk();

        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $user->id,
            'type' => 'task',
        ]);
    }

    public function test_user_can_mark_a_notification_as_read_and_unread(): void
    {
        $user = User::factory()->create();
        $user->tasks()->create([
            'title' => 'Prepare presentation',
            'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        app(NotificationCenterService::class)->syncForUser($user);
        $notification = UserNotification::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($user)
            ->patch(route('notifications.unread', $notification))
            ->assertRedirect();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_change_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $notification = $owner->userNotifications()->create([
            'source_key' => 'task:manual-test',
            'source_type' => 'task',
            'source_id' => 1,
            'type' => 'task',
            'type_label' => 'Deadline tugas',
            'title' => 'Private task',
            'description' => 'Private reminder',
            'scheduled_at' => now()->addDay(),
            'target_url' => route('tasks.index', [], false),
            'is_overdue' => false,
            'is_active' => true,
        ]);

        $this->actingAs($otherUser)
            ->patch(route('notifications.read', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_all_as_read_only_updates_the_current_users_notifications(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstNotification = $firstUser->userNotifications()->create([
            'source_key' => 'task:first-user',
            'source_type' => 'task',
            'type' => 'task',
            'type_label' => 'Deadline tugas',
            'title' => 'First user task',
            'scheduled_at' => now()->addDay(),
            'target_url' => route('tasks.index', [], false),
        ]);

        $secondNotification = $secondUser->userNotifications()->create([
            'source_key' => 'task:second-user',
            'source_type' => 'task',
            'type' => 'task',
            'type_label' => 'Deadline tugas',
            'title' => 'Second user task',
            'scheduled_at' => now()->addDay(),
            'target_url' => route('tasks.index', [], false),
        ]);

        $this->actingAs($firstUser)
            ->patch(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull($firstNotification->fresh()->read_at);
        $this->assertNull($secondNotification->fresh()->read_at);
    }

    public function test_notification_history_only_shows_the_signed_in_users_records(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstUser->tasks()->create([
            'title' => 'First account private deadline',
            'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        app(NotificationCenterService::class)->syncForUser($firstUser);

        $this->actingAs($secondUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('First account private deadline');

        $this->assertDatabaseCount('user_notifications', 1);
    }

    public function test_user_cannot_open_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $notification = $owner->userNotifications()->create([
            'source_key' => 'event:private-test',
            'source_type' => 'event',
            'type' => 'event',
            'type_label' => 'Agenda pribadi',
            'title' => 'Private event',
            'scheduled_at' => now()->addDay(),
            'target_url' => route('calendar.index', [], false),
            'is_active' => true,
        ]);

        $this->actingAs($otherUser)
            ->get(route('notifications.open', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }


    public function test_layout_sync_is_throttled_but_notification_history_forces_a_refresh(): void
    {
        $user = User::factory()->create();

        $user->tasks()->create([
            'title' => 'Existing reminder',
            'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertDatabaseCount('user_notifications', 1);

        $user->tasks()->create([
            'title' => 'New reminder during cooldown',
            'deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        // A normal page render must not rebuild every reminder again.
        $this->get(route('tasks.index'))->assertOk();

        $this->assertDatabaseCount('user_notifications', 1);

        // The history page is an explicit refresh point and must be current.
        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('New reminder during cooldown');

        $this->assertDatabaseCount('user_notifications', 2);
    }

    public function test_layout_reminder_sync_cooldown_is_scoped_per_user(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstUser->tasks()->create([
            'title' => 'First user reminder',
            'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $secondUser->tasks()->create([
            'title' => 'Second user reminder',
            'deadline' => now()->addDay()->format('Y-m-d H:i:s'),
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $this->actingAs($firstUser)
            ->get(route('dashboard'))
            ->assertOk();

        $this->actingAs($secondUser)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $firstUser->id,
            'title' => 'First user reminder',
        ]);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $secondUser->id,
            'title' => 'Second user reminder',
        ]);

        $this->assertDatabaseCount('user_notifications', 2);
    }

    public function test_class_and_calendar_reminders_are_saved(): void
    {
        $user = User::factory()->create();
        $today = now('Asia/Jakarta');
        $classDate = $today->copy()->addDay();
        $dayNames = [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
            5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu',
        ];
        $classDay = $dayNames[$classDate->dayOfWeek];

        $semester = $user->semesters()->create([
            'name' => 'Semester Test',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'start_date' => $today->copy()->subDay()->toDateString(),
            'end_date' => $today->copy()->addMonths(4)->toDateString(),
            'is_active' => true,
        ]);

        $semester->courses()->create([
            'user_id' => $user->id,
            'name' => 'Test Course',
            'sks' => 3,
            'day_of_week' => $classDay,
            'start_time' => '08:00:00',
            'end_time' => '09:30:00',
            'color' => '#786BF6',
        ]);

        $user->calendarEvents()->create([
            'title' => 'Student Organization Meeting',
            'event_date' => $today->copy()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'type' => 'organization',
            'color' => '#786BF6',
            'is_all_day' => false,
        ]);

        app(NotificationCenterService::class)->syncForUser($user);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->id,
            'source_type' => 'class',
            'title' => 'Test Course',
        ]);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $user->id,
            'source_type' => 'event',
            'title' => 'Student Organization Meeting',
        ]);
    }
}
