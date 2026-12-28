<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropRangeTriggers();

        try {
            Schema::table('exams', function (Blueprint $table) {
                $table->decimal('max_grade', 5, 2)->change();
                $table->decimal('min_grade', 5, 2)->change();
            });

            Schema::table('grades', function (Blueprint $table) {
                $table->decimal('grade', 5, 2)->change();
            });
        } finally {
            $this->createRangeTriggers();
        }
    }

    public function down(): void
    {
        $hasFractionalExamGrades = DB::table('exams')
            ->whereRaw('max_grade <> FLOOR(max_grade)')
            ->orWhereRaw('min_grade <> FLOOR(min_grade)')
            ->exists();

        if ($hasFractionalExamGrades) {
            throw new RuntimeException('Cannot restore integer exam grade columns while fractional values exist.');
        }

        $this->dropRangeTriggers();

        try {
            Schema::table('exams', function (Blueprint $table) {
                $table->unsignedInteger('max_grade')->change();
                $table->unsignedInteger('min_grade')->change();
            });

            Schema::table('grades', function (Blueprint $table) {
                $table->decimal('grade')->change();
            });
        } finally {
            $this->createRangeTriggers();
        }
    }

    private function dropRangeTriggers(): void
    {
        foreach (['exams', 'grades'] as $table) {
            foreach (['insert', 'update'] as $event) {
                DB::unprepared("DROP TRIGGER IF EXISTS validate_{$table}_{$event}");
            }
        }
    }

    private function createRangeTriggers(): void
    {
        $conditions = [
            'exams' => 'NEW.duration < 1 OR NEW.max_grade NOT BETWEEN 10 AND 100 OR NEW.min_grade < 0 OR NEW.min_grade >= NEW.max_grade OR EXISTS (SELECT 1 FROM grades WHERE exam_id = NEW.id AND grade > NEW.max_grade)',
            'grades' => 'NEW.grade < 0 OR NEW.grade > (SELECT max_grade FROM exams WHERE id = NEW.exam_id)',
        ];
        $sqlite = DB::getDriverName() === 'sqlite';

        foreach ($conditions as $table => $condition) {
            foreach (['insert', 'update'] as $event) {
                $trigger = "CREATE TRIGGER validate_{$table}_{$event} BEFORE {$event} ON {$table} ";
                DB::unprepared($trigger.($sqlite
                    ? "WHEN $condition BEGIN SELECT RAISE(ABORT, 'Invalid academic value'); END"
                    : "FOR EACH ROW BEGIN IF $condition THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid academic value'; END IF; END"));
            }
        }
    }
};
