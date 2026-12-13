<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Stable source keys prevent duplicate reminders on page refresh.
            $table->string('source_key', 191);
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id')->nullable();

            $table->string('type', 30);
            $table->string('type_label', 80);
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('scheduled_at');
            $table->string('target_url', 2048);

            $table->boolean('is_overdue')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('read_at')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'source_key'], 'user_notifications_user_source_unique');
            $table->index(['user_id', 'is_active', 'scheduled_at'], 'user_notifications_active_schedule_index');
            $table->index(['user_id', 'read_at'], 'user_notifications_user_read_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
