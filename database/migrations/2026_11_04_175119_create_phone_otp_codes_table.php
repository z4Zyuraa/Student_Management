<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phone_otp_codes', function (Blueprint $table) {
            $table->id();

            // Nomor HP tujuan OTP
            $table->string('phone', 20);

            // Hash kode OTP, bukan kode aslinya
            $table->string('code_hash');

            // Tujuan penggunaan OTP
            $table->string('purpose', 30)->default('authentication');

            // Jumlah percobaan verifikasi
            $table->unsignedTinyInteger('attempts')->default(0);

            // Masa berlaku kode OTP
            $table->timestamp('expires_at');

            // Waktu kode berhasil digunakan
            $table->timestamp('used_at')->nullable();

            $table->timestamps();

            $table->index(
                ['phone', 'purpose', 'used_at'],
                'phone_otp_lookup_index'
            );

            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_otp_codes');
    }
};
