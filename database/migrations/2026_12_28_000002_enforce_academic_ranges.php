<?php

// Student name: __________ | University ID: __________

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // These rules also protect imports and writes outside the web interface.
    private function conditions(bool $sqlite): array
    {
        $age = fn (int $years) => $sqlite ? "date('now','-$years years')" : "DATE_SUB(CURRENT_DATE, INTERVAL $years YEAR)";

        return [
            'users' => 'NEW.birth_date > '.$age(18),
            'students' => 'NEW.birth_date > '.$age(17),
            'courses' => 'NEW.credit_hours NOT BETWEEN 1 AND 6 OR NEW.academic_year < 1',
            'sections' => 'NEW.capacity < 1',
            'semesters' => 'NEW.end_date <= NEW.start_date',
            'lectures' => 'NEW.duration < 1 OR NEW.lecture_date > CURRENT_DATE',
            'exams' => 'NEW.duration < 1 OR NEW.max_grade NOT BETWEEN 10 AND 100 OR NEW.min_grade < 0 OR NEW.min_grade >= NEW.max_grade OR EXISTS (SELECT 1 FROM grades WHERE exam_id = NEW.id AND grade > NEW.max_grade)',
            'grades' => 'NEW.grade < 0 OR NEW.grade > (SELECT max_grade FROM exams WHERE id = NEW.exam_id)',
        ];
    }

    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        foreach ($this->conditions($sqlite) as $table => $condition) {
            foreach (['insert', 'update'] as $event) {
                $trigger = "CREATE TRIGGER validate_{$table}_{$event} BEFORE {$event} ON {$table} ";
                DB::unprepared($trigger.($sqlite
                    ? "WHEN $condition BEGIN SELECT RAISE(ABORT, 'Invalid academic value'); END"
                    : "FOR EACH ROW BEGIN IF $condition THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid academic value'; END IF; END"));
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->conditions(false)) as $table) {
            foreach (['insert', 'update'] as $event) {
                DB::unprepared("DROP TRIGGER IF EXISTS validate_{$table}_{$event}");
            }
        }
    }
};
