<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Email dan password menjadi opsional
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();

            // Identitas nomor HP
            $table->string('phone', 20)->nullable();
            $table->timestamp('phone_verified_at')->nullable();

            // Identitas akun Google
            $table->string('google_id')->nullable();

            // Unique indexes
            $table->unique('phone', 'users_phone_unique');
            $table->unique('google_id', 'users_google_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_phone_unique');
            $table->dropUnique('users_google_id_unique');

            $table->dropColumn([
                'phone',
                'phone_verified_at',
                'google_id',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};
