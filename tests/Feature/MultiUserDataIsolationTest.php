<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiUserDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_the_plant3ra_dashboard(): void
    {
        $this->get('/')
            ->assertRedirect('/login');
    }

    public function test_users_can_create_the_same_academic_semester_independently(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstUser->semesters()->create([
            'name' => 'Semester Ganjil',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);

        $secondUser->semesters()->create([
            'name' => 'Semester Ganjil',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);

        $this->assertDatabaseCount('semesters', 2);
    }

    public function test_finance_and_tasks_pages_only_show_the_signed_in_users_records(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstUser->transactions()->create([
            'type' => 'income',
            'category' => 'Allowance',
            'description' => 'My private allowance',
            'amount' => 100000,
            'transaction_date' => now()->toDateString(),
        ]);

        $secondUser->transactions()->create([
            'type' => 'income',
            'category' => 'Allowance',
            'description' => 'Another user private allowance',
            'amount' => 900000,
            'transaction_date' => now()->toDateString(),
        ]);

        $firstUser->tasks()->create([
            'title' => 'My private task',
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $secondUser->tasks()->create([
            'title' => 'Another user private task',
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $this->actingAs($firstUser)
            ->get('/finance')
            ->assertOk()
            ->assertSee('My private allowance')
            ->assertDontSee('Another user private allowance');

        $this->actingAs($firstUser)
            ->get('/tasks')
            ->assertOk()
            ->assertSee('My private task')
            ->assertDontSee('Another user private task');
    }


    public function test_academic_and_calendar_pages_only_show_the_current_users_records(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstSemester = $firstUser->semesters()->create([
            'name' => 'My Semester',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);

        $secondSemester = $secondUser->semesters()->create([
            'name' => 'Other Semester',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);

        $firstSemester->courses()->create([
            'user_id' => $firstUser->id,
            'name' => 'My Course',
            'sks' => 2,
        ]);

        $secondSemester->courses()->create([
            'user_id' => $secondUser->id,
            'name' => 'Other User Course',
            'sks' => 2,
        ]);

        $eventDate = now()->toDateString();
        $firstUser->calendarEvents()->create([
            'title' => 'My Calendar Event',
            'event_date' => $eventDate,
            'type' => 'personal',
            'color' => '#786BF6',
            'is_all_day' => true,
        ]);

        $secondUser->calendarEvents()->create([
            'title' => 'Other User Calendar Event',
            'event_date' => $eventDate,
            'type' => 'personal',
            'color' => '#786BF6',
            'is_all_day' => true,
        ]);

        $this->actingAs($firstUser)
            ->get('/academic')
            ->assertOk()
            ->assertSee('My Course')
            ->assertDontSee('Other User Course');

        $this->actingAs($firstUser)
            ->get('/calendar?month=' . now()->format('Y-m') . '&date=' . $eventDate)
            ->assertOk()
            ->assertSee('My Calendar Event')
            ->assertDontSee('Other User Calendar Event');
    }

    public function test_new_finance_records_are_owned_by_the_signed_in_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/finance/transactions', [
                'type' => 'expense',
                'category' => 'Food',
                'description' => 'Lunch',
                'amount' => 25000,
                'transaction_date' => now()->toDateString(),
            ])
            ->assertRedirect('/finance');

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'description' => 'Lunch',
            'amount' => 25000,
        ]);
    }

    public function test_user_cannot_change_another_users_task(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $otherUsersTask = $secondUser->tasks()->create([
            'title' => 'Protected task',
            'priority' => 'normal',
            'status' => 'todo',
        ]);

        $this->actingAs($firstUser)
            ->patch(route('tasks.status.update', $otherUsersTask), [
                'status' => 'completed',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $otherUsersTask->id,
            'user_id' => $secondUser->id,
            'status' => 'todo',
        ]);
    }

    public function test_user_cannot_delete_another_users_calendar_event(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $otherUsersEvent = $secondUser->calendarEvents()->create([
            'title' => 'Protected event',
            'event_date' => now()->toDateString(),
            'type' => 'personal',
            'color' => '#786BF6',
            'is_all_day' => true,
        ]);

        $this->actingAs($firstUser)
            ->delete(route('calendar.events.destroy', $otherUsersEvent))
            ->assertNotFound();

        $this->assertDatabaseHas('calendar_events', [
            'id' => $otherUsersEvent->id,
            'user_id' => $secondUser->id,
        ]);
    }

    public function test_user_cannot_attach_a_task_to_another_users_course(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $otherUsersSemester = $secondUser->semesters()->create([
            'name' => 'Semester Ganjil',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);

        $otherUsersCourse = $otherUsersSemester->courses()->create([
            'user_id' => $secondUser->id,
            'name' => 'Private course',
            'sks' => 2,
        ]);

        $this->actingAs($firstUser)
            ->from('/tasks')
            ->post('/tasks', [
                'course_id' => $otherUsersCourse->id,
                'title' => 'Attempted cross-user task',
                'priority' => 'normal',
            ])
            ->assertRedirect('/tasks')
            ->assertSessionHasErrors('course_id');

        $this->assertDatabaseMissing('tasks', [
            'title' => 'Attempted cross-user task',
        ]);
    }
}
