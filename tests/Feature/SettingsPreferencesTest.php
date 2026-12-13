<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_settings(): void
    {
        $this->get(route('settings.index'))
            ->assertRedirect(route('login'));
    }

    public function test_signed_in_user_can_open_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Account settings')
            ->assertSee('Appearance');
    }

    public function test_account_name_can_be_updated_without_changing_email(): void
    {
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'student@example.test',
        ]);

        $this->actingAs($user)
            ->put(route('settings.account.update'), [
                'name' => 'New Display Name',
            ])
            ->assertRedirect(route('settings.index', ['section' => 'account']));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Display Name',
            'email' => 'student@example.test',
        ]);
    }

    public function test_appearance_preferences_are_saved_for_the_current_user_only(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->actingAs($firstUser)
            ->put(route('settings.appearance.update'), [
                'theme' => 'dark',
                'accent_color' => 'sage',
            ])
            ->assertRedirect(route('settings.index', ['section' => 'appearance']));

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $firstUser->id,
            'theme' => 'dark',
            'accent_color' => 'sage',
        ]);

        $this->assertDatabaseMissing('user_preferences', [
            'user_id' => $secondUser->id,
        ]);
    }

    public function test_notification_preferences_are_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.notifications.update'), [
                'notify_tasks' => '0',
                'notify_classes' => '1',
                'notify_events' => '0',
            ])
            ->assertRedirect(route('settings.index', ['section' => 'notifications']));

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'notify_tasks' => 0,
            'notify_classes' => 1,
            'notify_events' => 0,
        ]);
    }

    public function test_study_preferences_are_saved_and_used_by_the_timer_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.study.update'), [
                'focus_duration_minutes' => 40,
                'short_break_minutes' => 7,
                'long_break_minutes' => 20,
            ])
            ->assertRedirect(route('settings.index', ['section' => 'study']));

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'focus_duration_minutes' => 40,
            'short_break_minutes' => 7,
            'long_break_minutes' => 20,
        ]);

        $this->actingAs($user)
            ->get(route('study-planner.index'))
            ->assertOk()
            ->assertSee('data-focus-duration="40"', false)
            ->assertSee('data-short-break-duration="7"', false)
            ->assertSee('data-long-break-duration="20"', false);
    }

    public function test_focus_duration_below_25_minutes_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.study.update'), [
                'focus_duration_minutes' => 20,
                'short_break_minutes' => 5,
                'long_break_minutes' => 15,
            ])
            ->assertSessionHasErrors('focus_duration_minutes');
    }

    public function test_focus_duration_can_be_updated_from_the_study_timer(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson(route('settings.study.focus-duration'), [
                'focus_duration_minutes' => 50,
            ])
            ->assertOk()
            ->assertJsonPath('focus_duration_minutes', 50);

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'focus_duration_minutes' => 50,
        ]);
    }
}
