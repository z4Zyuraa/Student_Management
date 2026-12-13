<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_language_settings(): void
    {
        $this->get(route('settings.index', ['section' => 'language']))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_save_indonesian_as_their_language(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.language.update'), ['locale' => 'id'])
            ->assertRedirect(route('settings.index', ['section' => 'language']));

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'locale' => 'id',
        ]);

        $this->actingAs($user)
            ->get(route('settings.index', ['section' => 'language']))
            ->assertOk()
            ->assertSee('Bahasa & Wilayah')
            ->assertSee('Pilih bahasa yang ingin Anda gunakan di Plant3ra.')
            ->assertSee('lang="id"', false);
    }

    public function test_language_preference_is_isolated_per_user(): void
    {
        $indonesianUser = User::factory()->create();
        $englishUser = User::factory()->create();

        $indonesianUser->preferences()->create(['locale' => 'id']);
        $englishUser->preferences()->create(['locale' => 'en']);

        $this->actingAs($indonesianUser)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Pengaturan akun')
            ->assertSee('lang="id"', false)
            ->assertDontSee('Account settings');

        $this->actingAs($englishUser)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Account settings')
            ->assertSee('lang="en"', false)
            ->assertDontSee('Pengaturan akun');
    }

    public function test_unsupported_language_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.language.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }
}
