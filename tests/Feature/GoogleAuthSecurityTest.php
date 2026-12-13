<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_callback_rejects_a_missing_google_user_id(): void
    {
        $existingUser = User::factory()->create([
            'google_id' => null,
        ]);

        $googleUser = SocialiteUser::fake([
            'id' => null,
            'email' => 'verified@example.test',
            'user' => [
                'email_verified' => true,
            ],
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andReturn($googleUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $existingUser->id,
            'google_id' => null,
        ]);
    }
}
