<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_pages_include_baseline_security_headers_and_are_not_cacheable(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Pragma', 'no-cache');

        // Periksa isi Cache-Control tanpa bergantung pada urutannya.
        $cacheControl = $response->headers->get('Cache-Control', '');

        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
    }

    public function test_hsts_is_only_added_for_https_requests(): void
    {
        $user = User::factory()->create();

        $dashboardPath = route('dashboard', [], false);

        // HTTP tidak boleh menerima HSTS.
        $this->actingAs($user)
            ->get('http://localhost' . $dashboardPath)
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');

        // HTTPS harus menerima HSTS.
        $this->actingAs($user)
            ->get('https://localhost' . $dashboardPath)
            ->assertOk()
            ->assertHeader(
                'Strict-Transport-Security',
                'max-age=31536000'
            );
    }
}