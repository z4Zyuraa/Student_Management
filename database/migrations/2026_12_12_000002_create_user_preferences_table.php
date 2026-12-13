<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('theme', 20)->default('light');
            $table->string('accent_color', 20)->default('terracotta');

            $table->boolean('notify_tasks')->default(true);
            $table->boolean('notify_classes')->default(true);
            $table->boolean('notify_events')->default(true);

            $table->unsignedSmallInteger('focus_duration_minutes')->default(25);
            $table->unsignedTinyInteger('short_break_minutes')->default(5);
            $table->unsignedTinyInteger('long_break_minutes')->default(15);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
