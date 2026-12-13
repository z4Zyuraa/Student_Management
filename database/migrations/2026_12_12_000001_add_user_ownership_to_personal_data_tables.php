<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $ownedTables = [
        'semesters',
        'courses',
        'transactions',
        'tasks',
        'study_goals',
        'study_sessions',
        'calendar_events',
    ];

    public function up(): void
    {
        $userCount = DB::table('users')->count();
        $hasLegacyData = false;

        foreach ($this->ownedTables as $tableName) {
            if (DB::table($tableName)->exists()) {
                $hasLegacyData = true;
                break;
            }
        }

        // Never guess which account owns existing records if ownership is ambiguous.
        if ($hasLegacyData && $userCount !== 1) {
            throw new \RuntimeException(
                'Plant3ra ownership migration stopped: existing personal data was found, '
                . 'but the database does not contain exactly one user. Assign the legacy '
                . 'records to their correct users before running this migration again.'
            );
        }

        $legacyOwnerId = $userCount === 1
            ? DB::table('users')->value('id')
            : null;

        // The old unique rule was global. Each user must be able to create
        // the same academic year and term independently.
        Schema::table('semesters', function (Blueprint $table) {
            $table->dropUnique('semesters_academic_year_term_unique');
        });

        // Add nullable columns first so existing records can be safely backfilled.
        foreach ($this->ownedTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->unsignedBigInteger('user_id')->nullable();
                $table->index('user_id', $tableName . '_user_id_index');
            });
        }

        if ($legacyOwnerId !== null) {
            foreach ($this->ownedTables as $tableName) {
                DB::table($tableName)
                    ->whereNull('user_id')
                    ->update(['user_id' => $legacyOwnerId]);
            }
        }

        // Make user_id mandatory and add its foreign key. Including change()
        // makes SQLite rebuild the table and retain the foreign-key definition.
        foreach ($this->ownedTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->cascadeOnDelete();
            });
        }

        Schema::table('semesters', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'academic_year', 'term'],
                'semesters_user_academic_year_term_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('semesters', function (Blueprint $table) {
            $table->dropUnique('semesters_user_academic_year_term_unique');
        });

        foreach ($this->ownedTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex($tableName . '_user_id_index');
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            });
        }

        Schema::table('semesters', function (Blueprint $table) {
            $table->unique(['academic_year', 'term']);
        });
    }
};
