<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PhoneOtpDelivery;
use App\Services\PhoneOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PhoneOtpController extends Controller
{
    // Membatasi permintaan OTP per nomor dan per alamat IP.
    private function checkRequestLimit(
        Request $request,
        string $purpose,
        string $phone
    ): void {
        $phoneKey = 'otp:request:' . $purpose . ':' . hash('sha256', $phone);
        $ipKey = 'otp:request-ip:' . $purpose . ':' . $request->ip();

        if (
            RateLimiter::tooManyAttempts($phoneKey, 3) ||
            RateLimiter::tooManyAttempts($ipKey, 10)
        ) {
            throw ValidationException::withMessages([
                'phone' => 'Terlalu banyak permintaan OTP. Silakan coba lagi nanti.',
            ]);
        }

        RateLimiter::hit($phoneKey, 60);
        RateLimiter::hit($ipKey, 60);
    }

    // Membatasi percobaan verifikasi OTP per nomor dan per alamat IP.
    private function checkVerificationLimit(
        Request $request,
        string $purpose,
        string $phone
    ): void {
        $phoneKey = 'otp:verify:' . $purpose . ':' . hash('sha256', $phone);
        $ipKey = 'otp:verify-ip:' . $purpose . ':' . $request->ip();

        if (
            RateLimiter::tooManyAttempts($phoneKey, 5) ||
            RateLimiter::tooManyAttempts($ipKey, 30)
        ) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan verifikasi. Silakan coba lagi nanti.',
            ]);
        }

        RateLimiter::hit($phoneKey, 60);
        RateLimiter::hit($ipKey, 60);
    }

    // Meminta OTP untuk pendaftaran.
    public function requestRegistrationOtp(
        Request $request,
        PhoneOtpService $otpService,
        PhoneOtpDelivery $delivery
    ) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'regex:/^\+[1-9]\d{7,14}$/',
            ],
        ]);

        $phone = $validated['phone'];

        // Terapkan rate limit sebelum memeriksa apakah nomor sudah terdaftar.
        $this->checkRequestLimit($request, 'registration', $phone);
        $delivery->assertAvailable();

        // Simpan sesi dengan cara yang sama agar respons tidak membocorkan
        // apakah nomor tersebut sudah terdaftar atau belum.
        $request->session()->put('pending_phone_registration', [
            'name' => $validated['name'],
            'phone' => $phone,
        ]);

        if (! User::where('phone', $phone)->exists()) {
            $code = $otpService->generate($phone, 'registration');
            $delivery->send($phone, $code);
        }

        return back()->with(
            'status',
            'Jika nomor HP dapat digunakan untuk pendaftaran, kode verifikasi akan dikirim.'
        );
    }

    // Memverifikasi OTP pendaftaran.
    public function verifyRegistrationOtp(
        Request $request,
        PhoneOtpService $otpService
    ) {
        $validated = $request->validate([
            'phone' => 'required|string',
            'code' => 'required|digits:6',
        ]);

        $pending = $request->session()->get(
            'pending_phone_registration'
        );

        if (
            ! $pending ||
            ! hash_equals($pending['phone'], $validated['phone'])
        ) {
            throw ValidationException::withMessages([
                'phone' => 'Sesi pendaftaran tidak valid. Silakan meminta OTP kembali.',
            ]);
        }

        $this->checkVerificationLimit(
            $request,
            'registration',
            $validated['phone']
        );

        $verified = $otpService->verify(
            $validated['phone'],
            $validated['code'],
            'registration'
        );

        // Gunakan pesan yang sama untuk OTP tidak valid dan nomor yang sudah ada.
        if (! $verified || User::where('phone', $validated['phone'])->exists()) {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP salah, kedaluwarsa, atau sudah digunakan.',
            ]);
        }

        $user = User::create([
            'name' => $pending['name'],
            'phone' => $pending['phone'],
        ]);

        $user->phone_verified_at = now();
        $user->save();

        Auth::login($user);

        $request->session()->regenerate();
        $request->session()->forget('pending_phone_registration');

        return redirect()->intended(route('dashboard'));
    }

    // Meminta OTP untuk login.
    public function requestLoginOtp(
        Request $request,
        PhoneOtpService $otpService,
        PhoneOtpDelivery $delivery
    ) {
        $validated = $request->validate([
            'phone' => [
                'required',
                'string',
                'regex:/^\+[1-9]\d{7,14}$/',
            ],
        ]);

        $phone = $validated['phone'];

        $this->checkRequestLimit($request, 'login', $phone);
        $delivery->assertAvailable();

        $user = User::where('phone', $phone)
            ->whereNotNull('phone_verified_at')
            ->first();

        if ($user) {
            $code = $otpService->generate($phone, 'login');
            $delivery->send($phone, $code);
        }

        $request->session()->put('pending_phone_login', $phone);

        return back()->with(
            'status',
            'Jika nomor HP terdaftar, kode verifikasi akan dikirim.'
        );
    }

    // Memverifikasi OTP login.
    public function verifyLoginOtp(
        Request $request,
        PhoneOtpService $otpService
    ) {
        $validated = $request->validate([
            'phone' => 'required|string',
            'code' => 'required|digits:6',
        ]);

        $pendingPhone = $request->session()->get(
            'pending_phone_login'
        );

        if (
            ! $pendingPhone ||
            ! hash_equals($pendingPhone, $validated['phone'])
        ) {
            throw ValidationException::withMessages([
                'phone' => 'Sesi login tidak valid. Silakan meminta OTP kembali.',
            ]);
        }

        $this->checkVerificationLimit(
            $request,
            'login',
            $validated['phone']
        );

        $user = User::where('phone', $validated['phone'])
            ->whereNotNull('phone_verified_at')
            ->first();

        $verified = $otpService->verify(
            $validated['phone'],
            $validated['code'],
            'login'
        );

        if (! $user || ! $verified) {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP salah atau tidak dapat digunakan.',
            ]);
        }

        Auth::login($user);

        $request->session()->regenerate();
        $request->session()->forget('pending_phone_login');

        return redirect()->intended(route('dashboard'));
    }
}
