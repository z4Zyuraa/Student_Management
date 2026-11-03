<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_goals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('course_id')
                ->constrained('courses')
                ->cascadeOnDelete();

            $table->date('week_start');

            $table->unsignedInteger('target_minutes');

            $table->timestamps();

            $table->unique(['course_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_goals');
    }
};
