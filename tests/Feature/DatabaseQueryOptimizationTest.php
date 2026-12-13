<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseQueryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_history_is_paginated_and_preserves_active_filters(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 23; $i++) {
            $user->transactions()->create([
                'type' => 'expense',
                'category' => 'Food',
                'description' => 'Finance item ' . $i,
                'amount' => 1000 + $i,
                'transaction_date' => now()->toDateString(),
            ]);
        }

        $this->actingAs($user)
            ->get(route('finance.index', ['type' => 'expense', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('transactions', function ($transactions) {
                return $transactions instanceof \Illuminate\Pagination\LengthAwarePaginator
                    && $transactions->total() === 23
                    && $transactions->count() === 3
                    && str_contains($transactions->url(1), 'type=expense');
            });
    }

    public function test_task_history_is_paginated_and_preserves_status_filter(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 22; $i++) {
            $user->tasks()->create([
                'title' => 'Task item ' . $i,
                'priority' => 'normal',
                'status' => 'todo',
            ]);
        }

        $this->actingAs($user)
            ->get(route('tasks.index', ['status' => 'todo', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('tasks', function ($tasks) {
                return $tasks instanceof \Illuminate\Pagination\LengthAwarePaginator
                    && $tasks->total() === 22
                    && $tasks->count() === 2
                    && str_contains($tasks->url(1), 'status=todo');
            });
    }

    public function test_statistics_database_aggregates_match_user_owned_records(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $user->transactions()->create([
            'type' => 'income',
            'category' => 'Allowance',
            'amount' => 100000,
            'transaction_date' => now()->toDateString(),
        ]);
        $user->transactions()->create([
            'type' => 'expense',
            'category' => 'Food',
            'amount' => 20000,
            'transaction_date' => now()->toDateString(),
        ]);
        $user->transactions()->create([
            'type' => 'expense',
            'category' => 'Transport',
            'amount' => 10000,
            'transaction_date' => now()->toDateString(),
        ]);
        $otherUser->transactions()->create([
            'type' => 'income',
            'category' => 'Private',
            'amount' => 900000,
            'transaction_date' => now()->toDateString(),
        ]);

        $user->tasks()->create([
            'title' => 'Overdue todo',
            'priority' => 'normal',
            'status' => 'todo',
            'deadline' => now()->subDay(),
        ]);
        $user->tasks()->create([
            'title' => 'In progress',
            'priority' => 'normal',
            'status' => 'in_progress',
        ]);
        $user->tasks()->create([
            'title' => 'Completed this month',
            'priority' => 'normal',
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $semester = $user->semesters()->create([
            'name' => 'Current semester',
            'academic_year' => '2026/2027',
            'term' => 'Ganjil',
            'is_active' => true,
        ]);

        $course = $user->courses()->create([
            'semester_id' => $semester->id,
            'name' => 'Database Systems',
            'sks' => 3,
            'color' => '#786BF6',
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $completedAt = now()->subMinutes($i);
            $user->studySessions()->create([
                'course_id' => $course->id,
                'duration_minutes' => $i * 10,
                'started_at' => $completedAt->copy()->subMinutes($i * 10),
                'completed_at' => $completedAt,
            ]);
        }

        $otherUser->studySessions()->create([
            'duration_minutes' => 999,
            'started_at' => now()->subMinutes(1000),
            'completed_at' => now()->subMinutes(900),
        ]);

        $this->actingAs($user)
            ->get(route('statistics.index', ['month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertViewHas('monthlyIncome', 100000)
            ->assertViewHas('monthlyExpense', 30000)
            ->assertViewHas('monthlyNet', 70000)
            ->assertViewHas('tasksCreated', 3)
            ->assertViewHas('monthlyCompletedTasks', 1)
            ->assertViewHas('statusCounts', [
                'todo' => 1,
                'in_progress' => 1,
                'completed' => 1,
            ])
            ->assertViewHas('totalOverdue', 1)
            ->assertViewHas('monthlyStudyMinutes', 210)
            ->assertViewHas('monthlySessionsCount', 6)
            ->assertViewHas('recentSessions', function ($sessions) {
                return $sessions->count() === 5;
            })
            ->assertViewHas('courseStudyData', function ($courses) {
                return $courses->count() === 1
                    && $courses->first()['minutes'] === 210;
            })
            ->assertViewHas('expenseCategories', function ($categories) {
                return $categories->count() === 2
                    && $categories->first()['name'] === 'Food'
                    && $categories->first()['amount'] === 20000;
            });
    }
}
