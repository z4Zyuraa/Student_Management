<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();

            $table->string('title');
            $table->text('description')->nullable();

            $table->date('event_date');

            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->string('type', 30)->default('personal');

            $table->string('location')->nullable();

            $table->string('color', 7)->default('#786BF6');

            $table->boolean('is_all_day')->default(false);

            $table->timestamps();

            $table->index(['event_date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
