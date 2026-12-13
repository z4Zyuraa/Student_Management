<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreFeaturesImprovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_and_delete_their_own_task(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Old title',
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $this->actingAs($user)
            ->patch(route('tasks.update', $task), [
                'title' => 'Updated title',
                'description' => 'Updated description',
                'course_id' => null,
                'deadline' => null,
                'priority' => 'high',
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $user->id,
            'title' => 'Updated title',
            'priority' => 'high',
        ]);

        $this->actingAs($user)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_user_cannot_update_or_delete_another_users_task(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $task = $owner->tasks()->create([
            'title' => 'Protected task',
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $this->actingAs($otherUser)
            ->patch(route('tasks.update', $task), [
                'title' => 'Changed by another user',
                'course_id' => null,
                'priority' => 'high',
            ])
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->delete(route('tasks.destroy', $task))
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $owner->id,
            'title' => 'Protected task',
        ]);
    }

    public function test_task_search_only_returns_matching_current_user_tasks(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $user->tasks()->create(['title' => 'Database assignment', 'priority' => 'normal', 'status' => 'todo']);
        $user->tasks()->create(['title' => 'Web programming', 'priority' => 'normal', 'status' => 'todo']);
        $otherUser->tasks()->create(['title' => 'Private database task', 'priority' => 'normal', 'status' => 'todo']);

        $this->actingAs($user)
            ->get(route('tasks.index', ['search' => 'database']))
            ->assertOk()
            ->assertSee('Database assignment')
            ->assertDontSee('Web programming')
            ->assertDontSee('Private database task');
    }

    public function test_user_can_update_and_delete_their_own_transaction(): void
    {
        $user = User::factory()->create();
        $transaction = $user->transactions()->create([
            'type' => 'expense',
            'category' => 'Food',
            'description' => 'Lunch',
            'amount' => 25000,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->patch(route('finance.transactions.update', $transaction), [
                'type' => 'expense',
                'category' => 'Education',
                'description' => 'Book purchase',
                'amount' => 50000,
                'transaction_date' => now()->toDateString(),
                'notes' => 'Updated record',
            ])
            ->assertRedirect(route('finance.index'));

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'user_id' => $user->id,
            'category' => 'Education',
            'amount' => 50000,
        ]);

        $this->actingAs($user)
            ->delete(route('finance.transactions.destroy', $transaction))
            ->assertRedirect(route('finance.index'));

        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    public function test_user_cannot_change_another_users_transaction(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $transaction = $owner->transactions()->create([
            'type' => 'income',
            'category' => 'Allowance',
            'amount' => 100000,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->actingAs($otherUser)
            ->patch(route('finance.transactions.update', $transaction), [
                'type' => 'income',
                'category' => 'Allowance',
                'amount' => 999999,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->delete(route('finance.transactions.destroy', $transaction))
            ->assertNotFound();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'user_id' => $owner->id,
            'amount' => 100000,
        ]);
    }

    public function test_monthly_budget_is_saved_per_user_and_warning_is_shown(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->put(route('finance.budget.update'), [
                'monthly_budget_amount' => 100000,
            ])
            ->assertRedirect(route('finance.index'));

        $user->transactions()->create([
            'type' => 'expense',
            'category' => 'Food',
            'description' => 'Monthly food expenses',
            'amount' => 85000,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('85%')
            ->assertSee('Near budget limit');

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'monthly_budget_amount' => 100000,
        ]);

        $this->assertDatabaseMissing('user_preferences', [
            'user_id' => $otherUser->id,
            'monthly_budget_amount' => 100000,
        ]);
    }

    public function test_finance_filters_are_scoped_to_the_current_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $user->transactions()->create([
            'type' => 'expense',
            'category' => 'Food',
            'description' => 'Lunch at campus',
            'amount' => 20000,
            'transaction_date' => now()->toDateString(),
        ]);
        $otherUser->transactions()->create([
            'type' => 'expense',
            'category' => 'Food',
            'description' => 'Other user lunch',
            'amount' => 30000,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->get(route('finance.index', ['type' => 'expense', 'category' => 'Food', 'month' => now()->format('Y-m'), 'search' => 'campus']))
            ->assertOk()
            ->assertSee('Lunch at campus')
            ->assertDontSee('Other user lunch');
    }

    public function test_user_can_update_and_delete_their_own_calendar_event(): void
    {
        $user = User::factory()->create();
        $event = $user->calendarEvents()->create([
            'title' => 'Old event',
            'event_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'type' => 'personal',
            'color' => '#786BF6',
            'is_all_day' => false,
        ]);

        $this->actingAs($user)
            ->patch(route('calendar.events.update', $event), [
                'title' => 'Updated event',
                'event_date' => now()->toDateString(),
                'start_time' => '12:00',
                'end_time' => '13:00',
                'type' => 'organization',
                'color' => '#786BF6',
                'is_all_day' => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('calendar_events', [
            'id' => $event->id,
            'user_id' => $user->id,
            'title' => 'Updated event',
            'type' => 'organization',
        ]);

        $this->actingAs($user)
            ->delete(route('calendar.events.destroy', $event))
            ->assertRedirect();

        $this->assertDatabaseMissing('calendar_events', ['id' => $event->id]);
    }

    public function test_user_cannot_update_another_users_calendar_event(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $event = $owner->calendarEvents()->create([
            'title' => 'Protected event',
            'event_date' => now()->toDateString(),
            'type' => 'personal',
            'color' => '#786BF6',
            'is_all_day' => true,
        ]);

        $this->actingAs($otherUser)
            ->patch(route('calendar.events.update', $event), [
                'title' => 'Changed event',
                'event_date' => now()->toDateString(),
                'type' => 'personal',
                'color' => '#786BF6',
                'is_all_day' => '1',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('calendar_events', [
            'id' => $event->id,
            'user_id' => $owner->id,
            'title' => 'Protected event',
        ]);
    }

    public function test_user_can_delete_their_own_study_goal_and_session(): void
    {
        $user = User::factory()->create();
        $semester = $user->semesters()->create([
            'name' => 'Current semester',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);
        $course = $semester->courses()->create([
            'user_id' => $user->id,
            'name' => 'Database',
            'sks' => 3,
        ]);

        $goal = $user->studyGoals()->create([
            'course_id' => $course->id,
            'week_start' => now()->startOfWeek()->toDateString(),
            'target_minutes' => 300,
        ]);
        $session = $user->studySessions()->create([
            'course_id' => $course->id,
            'duration_minutes' => 25,
            'started_at' => now()->subMinutes(25),
            'completed_at' => now(),
        ]);

        $this->actingAs($user)
            ->delete(route('study-planner.goals.destroy', $goal))
            ->assertRedirect(route('study-planner.index'));
        $this->assertDatabaseMissing('study_goals', ['id' => $goal->id]);

        $this->actingAs($user)
            ->delete(route('study-planner.sessions.destroy', $session))
            ->assertRedirect(route('study-planner.index'));
        $this->assertDatabaseMissing('study_sessions', ['id' => $session->id]);
    }

    public function test_user_cannot_delete_another_users_study_goal_or_session(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $semester = $owner->semesters()->create([
            'name' => 'Owner semester',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);
        $course = $semester->courses()->create([
            'user_id' => $owner->id,
            'name' => 'Owner course',
            'sks' => 3,
        ]);
        $goal = $owner->studyGoals()->create([
            'course_id' => $course->id,
            'week_start' => now()->startOfWeek()->toDateString(),
            'target_minutes' => 300,
        ]);
        $session = $owner->studySessions()->create([
            'course_id' => $course->id,
            'duration_minutes' => 25,
            'started_at' => now()->subMinutes(25),
            'completed_at' => now(),
        ]);

        $this->actingAs($otherUser)
            ->delete(route('study-planner.goals.destroy', $goal))
            ->assertNotFound();
        $this->actingAs($otherUser)
            ->delete(route('study-planner.sessions.destroy', $session))
            ->assertNotFound();

        $this->assertDatabaseHas('study_goals', ['id' => $goal->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('study_sessions', ['id' => $session->id, 'user_id' => $owner->id]);
    }

    public function test_academic_schedule_rejects_overlapping_classes(): void
    {
        $user = User::factory()->create();
        $semester = $user->semesters()->create([
            'name' => 'Current semester',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);
        $semester->courses()->create([
            'user_id' => $user->id,
            'name' => 'Database',
            'sks' => 3,
            'day_of_week' => 'Senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ]);

        $this->actingAs($user)
            ->from(route('academic.index'))
            ->post(route('academic.courses.store'), [
                'semester_id' => $semester->id,
                'name' => 'Web Programming',
                'sks' => 3,
                'day_of_week' => 'Senin',
                'start_time' => '09:00',
                'end_time' => '10:00',
            ])
            ->assertRedirect(route('academic.index'))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseMissing('courses', ['name' => 'Web Programming']);
    }

    public function test_academic_schedule_requires_end_time_after_start_time(): void
    {
        $user = User::factory()->create();
        $semester = $user->semesters()->create([
            'name' => 'Current semester',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from(route('academic.index'))
            ->post(route('academic.courses.store'), [
                'semester_id' => $semester->id,
                'name' => 'Invalid schedule',
                'sks' => 3,
                'day_of_week' => 'Selasa',
                'start_time' => '11:00',
                'end_time' => '09:00',
            ])
            ->assertRedirect(route('academic.index'))
            ->assertSessionHasErrors('end_time');

        $this->assertDatabaseMissing('courses', ['name' => 'Invalid schedule']);
    }

    public function test_study_session_cannot_claim_more_time_than_has_elapsed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('study-planner.index'))
            ->post(route('study-planner.sessions.store'), [
                'course_id' => null,
                'duration_minutes' => 60,
                'started_at' => now()->subMinutes(5)->format('Y-m-d H:i:s'),
                'notes' => 'Attempted early completion',
            ])
            ->assertRedirect(route('study-planner.index'))
            ->assertSessionHasErrors('duration_minutes');

        $this->assertDatabaseCount('study_sessions', 0);
    }
}
