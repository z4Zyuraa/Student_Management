<?php

namespace Tests\Feature;

use App\Models\PhoneOtpCode;
use App\Models\User;
use App\Services\PhoneOtpDelivery;
use App\Services\PhoneOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PhoneOtpSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_request_does_not_reveal_an_existing_phone_number(): void
    {
        $phone = '+6281234567890';

        User::factory()->create([
            'phone' => $phone,
            'phone_verified_at' => now(),
        ]);

        $this->mock(PhoneOtpDelivery::class, function ($mock) {
            $mock->shouldReceive('assertAvailable')->once();
            $mock->shouldNotReceive('send');
        });

        $this->from(route('phone.register'))
            ->post(route('phone.register.request'), [
                'name' => 'Existing User',
                'phone' => $phone,
            ])
            ->assertRedirect(route('phone.register'))
            ->assertSessionHas(
                'status',
                'Jika nomor HP dapat digunakan untuk pendaftaran, kode verifikasi akan dikirim.'
            );

        $this->assertDatabaseCount('phone_otp_codes', 0);
    }

    public function test_registration_request_limit_is_applied_across_different_ips(): void
    {
        $phone = '+6281234567891';

        $this->mock(PhoneOtpDelivery::class, function ($mock) {
            $mock->shouldReceive('assertAvailable')->times(3);
            $mock->shouldReceive('send')->times(3);
        });

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->withServerVariables([
                'REMOTE_ADDR' => '192.0.2.' . $attempt,
            ])->from(route('phone.register'))->post(route('phone.register.request'), [
                'name' => 'Test User',
                'phone' => $phone,
            ])->assertRedirect(route('phone.register'));
        }

        $this->withServerVariables([
            'REMOTE_ADDR' => '192.0.2.4',
        ])->from(route('phone.register'))->post(route('phone.register.request'), [
            'name' => 'Test User',
            'phone' => $phone,
        ])->assertRedirect(route('phone.register'))
          ->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('phone_otp_codes', 3);
    }

    public function test_registration_verification_does_not_disclose_existing_phone_number(): void
    {
        $phone = '+6281234567892';

        User::factory()->create([
            'phone' => $phone,
            'phone_verified_at' => now(),
        ]);

        $this->withSession([
            'pending_phone_registration' => [
                'name' => 'Existing User',
                'phone' => $phone,
            ],
        ])->from(route('phone.register'))
          ->post(route('phone.register.verify'), [
              'phone' => $phone,
              'code' => '123456',
          ])
          ->assertRedirect(route('phone.register'))
          ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_otp_verification_attempts_are_rate_limited(): void
    {
        $phone = '+6281234567893';

        User::factory()->create([
            'phone' => $phone,
            'phone_verified_at' => now(),
        ]);

        $otpService = app(PhoneOtpService::class);
        $validCode = $otpService->generate($phone, 'login');
        $wrongCode = $validCode === '000000' ? '000001' : '000000';

        $this->withSession([
            'pending_phone_login' => $phone,
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('phone.login'))
                ->post(route('phone.login.verify'), [
                    'phone' => $phone,
                    'code' => $wrongCode,
                ])
                ->assertRedirect(route('phone.login'))
                ->assertSessionHasErrors('code');
        }

        $this->from(route('phone.login'))
            ->post(route('phone.login.verify'), [
                'phone' => $phone,
                'code' => $wrongCode,
            ])
            ->assertRedirect(route('phone.login'))
            ->assertSessionHasErrors('code');

        $this->assertSame(5, PhoneOtpCode::firstOrFail()->attempts);
    }


    public function test_valid_registration_otp_still_creates_and_authenticates_the_user(): void
    {
        $phone = '+6281234567894';
        $code = app(PhoneOtpService::class)->generate($phone, 'registration');

        $this->withSession([
            'pending_phone_registration' => [
                'name' => 'New Plant3ra User',
                'phone' => $phone,
            ],
        ])->post(route('phone.register.verify'), [
            'phone' => $phone,
            'code' => $code,
        ])->assertRedirect(route('dashboard'));

        $user = User::where('phone', $phone)->firstOrFail();

        $this->assertNotNull($user->phone_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_valid_login_otp_still_authenticates_the_user(): void
    {
        $phone = '+6281234567895';
        $user = User::factory()->create([
            'phone' => $phone,
            'phone_verified_at' => now(),
        ]);

        $code = app(PhoneOtpService::class)->generate($phone, 'login');

        $this->withSession([
            'pending_phone_login' => $phone,
        ])->post(route('phone.login.verify'), [
            'phone' => $phone,
            'code' => $code,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_local_otp_delivery_is_not_available_in_the_test_environment(): void
    {
        $this->expectException(RuntimeException::class);

        app(PhoneOtpDelivery::class)->assertAvailable();
    }
}
