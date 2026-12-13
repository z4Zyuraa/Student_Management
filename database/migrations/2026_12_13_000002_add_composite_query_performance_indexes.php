<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['user_id', 'transaction_date', 'id'], 'transactions_user_date_id_index');
            $table->index(['user_id', 'type', 'transaction_date'], 'transactions_user_type_date_index');
            $table->index(['user_id', 'category', 'transaction_date'], 'transactions_user_category_date_index');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->index(['user_id', 'status', 'deadline'], 'tasks_user_status_deadline_index');
            $table->index(['user_id', 'created_at'], 'tasks_user_created_at_index');
            $table->index(['user_id', 'completed_at'], 'tasks_user_completed_at_index');
        });

        Schema::table('study_sessions', function (Blueprint $table) {
            $table->index(['user_id', 'completed_at', 'course_id'], 'study_sessions_user_completed_course_index');
        });

        Schema::table('calendar_events', function (Blueprint $table) {
            $table->index(['user_id', 'event_date'], 'calendar_events_user_event_date_index');
        });

        Schema::table('semesters', function (Blueprint $table) {
            $table->index(['user_id', 'is_active'], 'semesters_user_active_index');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->index(['user_id', 'semester_id', 'name'], 'courses_user_semester_name_index');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex('courses_user_semester_name_index');
        });

        Schema::table('semesters', function (Blueprint $table) {
            $table->dropIndex('semesters_user_active_index');
        });

        Schema::table('calendar_events', function (Blueprint $table) {
            $table->dropIndex('calendar_events_user_event_date_index');
        });

        Schema::table('study_sessions', function (Blueprint $table) {
            $table->dropIndex('study_sessions_user_completed_course_index');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('tasks_user_status_deadline_index');
            $table->dropIndex('tasks_user_created_at_index');
            $table->dropIndex('tasks_user_completed_at_index');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_user_date_id_index');
            $table->dropIndex('transactions_user_type_date_index');
            $table->dropIndex('transactions_user_category_date_index');
        });
    }
};
