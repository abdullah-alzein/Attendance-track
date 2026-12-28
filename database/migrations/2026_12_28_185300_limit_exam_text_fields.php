<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropExamTriggers();

        try {
            Schema::table('exams', function (Blueprint $table) {
                $table->string('room', 50)->change();
            });

            Schema::table('exam_types', function (Blueprint $table) {
                $table->string('type_name', 50)->change();
            });
        } finally {
            $this->restoreExamTriggers();
        }
    }

    public function down(): void
    {
        $this->dropExamTriggers();

        try {
            Schema::table('exams', function (Blueprint $table) {
                $table->string('room')->change();
            });

            Schema::table('exam_types', function (Blueprint $table) {
                $table->string('type_name')->change();
            });
        } finally {
            $this->restoreExamTriggers();
        }
    }

    private function dropExamTriggers(): void
    {
        foreach (['exams', 'grades'] as $table) {
            foreach (['insert', 'update'] as $event) {
                DB::unprepared("DROP TRIGGER IF EXISTS validate_{$table}_{$event}");
            }
        }
    }

    private function restoreExamTriggers(): void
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
