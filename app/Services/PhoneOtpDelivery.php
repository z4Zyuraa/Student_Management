<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use RuntimeException;

class PhoneOtpDelivery
{
    public function assertAvailable(): void
    {
        if (
            ! app()->environment('local') ||
            ! config('services.phone_otp.local_log_enabled', false)
        ) {
            throw new RuntimeException(
                'Phone OTP delivery is not configured. Enable the local-only OTP log for development or configure a delivery provider.'
            );
        }
    }

    public function send(string $phone, string $code): void
    {
        $this->assertAvailable();

        // Log OTP hanya untuk pengujian lokal yang diaktifkan secara eksplisit.
        // Gunakan channel terpisah dengan retensi satu hari.
        Log::channel('otp-local')->notice('LOCAL OTP DELIVERY', [
            'phone_suffix' => substr($phone, -4),
            'code' => $code,
        ]);
    }
}
