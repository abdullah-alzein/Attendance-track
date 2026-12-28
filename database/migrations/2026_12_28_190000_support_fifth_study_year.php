<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite tests create the five-year student enum in the initial migration.
            foreach (['insert', 'update'] as $event) {
                DB::statement("CREATE TRIGGER course_year_{$event} BEFORE {$event} ON courses
                    WHEN NEW.academic_year NOT BETWEEN 1 AND 5
                    BEGIN SELECT RAISE(ABORT, 'Invalid course year'); END");
            }

            return;
        }

        if (DB::table('courses')->whereNotBetween('academic_year', [1, 5])->exists()) {
            throw new RuntimeException('Review courses outside study years 1 to 5 before migrating.');
        }

        DB::statement("ALTER TABLE students MODIFY academic_year ENUM('1','2','3','4','5') NOT NULL");
        DB::statement('ALTER TABLE courses ADD CONSTRAINT course_study_year CHECK (academic_year BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS course_year_insert');
            DB::statement('DROP TRIGGER IF EXISTS course_year_update');

            return;
        }

        if (DB::table('students')->where('academic_year', '5')->exists()) {
            throw new RuntimeException('Cannot remove year 5 while fifth-year students exist.');
        }

        DB::statement("ALTER TABLE students MODIFY academic_year ENUM('1','2','3','4') NOT NULL");
        DB::statement('ALTER TABLE courses DROP CONSTRAINT course_study_year');
    }
};
