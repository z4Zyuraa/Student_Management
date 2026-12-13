<?php

namespace App\Services;

use App\Models\PhoneOtpCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PhoneOtpService
{
    // Membuat kode OTP baru
    public function generate(
        string $phone,
        string $purpose = 'authentication'
    ): string {
        // Membuat kode OTP enam digit
        $code = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        DB::transaction(function () use ($phone, $purpose, $code) {

            // Menonaktifkan OTP sebelumnya
            PhoneOtpCode::where('phone', $phone)
                ->where('purpose', $purpose)
                ->whereNull('used_at')
                ->update([
                    'used_at' => now()
                ]);

            // Menyimpan OTP dalam bentuk hash
            PhoneOtpCode::create([
                'phone' => $phone,
                'code_hash' => Hash::make($code),
                'purpose' => $purpose,
                'attempts' => 0,
                'expires_at' => now()->addMinutes(5),
            ]);
        });

        // Kode asli dikembalikan untuk dikirim oleh OTP provider
        return $code;
    }

    // Memverifikasi kode OTP
    public function verify(
        string $phone,
        string $code,
        string $purpose = 'authentication'
    ): bool {

        return DB::transaction(function () use (
            $phone,
            $code,
            $purpose
        ) {
            // Mengambil OTP terbaru yang belum digunakan
            $otp = PhoneOtpCode::where('phone', $phone)
                ->where('purpose', $purpose)
                ->whereNull('used_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            // Memastikan OTP masih bisa digunakan
            if (!$otp || !$otp->isUsable()) {
                return false;
            }

            // Memeriksa format dan kecocokan kode
            if (
                !preg_match('/^\d{6}$/', $code) ||
                !Hash::check($code, $otp->code_hash)
            ) {
                $otp->increment('attempts');

                return false;
            }

            // Menandai OTP sebagai sudah digunakan
            $otp->update([
                'used_at' => now()
            ]);

            return true;
        });
    }
}
