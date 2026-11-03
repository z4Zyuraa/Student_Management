<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('semester_id')
                ->constrained('semesters')
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('code')->nullable();

            $table->unsignedTinyInteger('sks')->default(2);

            $table->string('lecturer')->nullable();
            $table->string('day_of_week', 15)->nullable();

            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->string('room')->nullable();
            $table->string('color', 7)->default('#786BF6');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};