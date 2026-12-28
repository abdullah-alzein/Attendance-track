<?php

// Student name: __________ | University ID: __________

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('department_name')->unique();
            $table->string('module')->nullable();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('role_name')->unique();
            $table->enum('level', ['admin', 'manager', 'clerk', 'student']);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('permission_name')->unique();
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->enum('ability', ['view', 'write', 'manage']);
            $table->timestamps();
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->string('semester_name');
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone');
            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->string('photo')->nullable();
            $table->date('birth_date');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('course_name')->unique();
            $table->string('course_code')->unique();
            $table->unsignedInteger('credit_hours');
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('instructor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->unsignedInteger('academic_year');
            $table->text('description')->nullable();
            $table->foreignId('prerequisite_id')->nullable()->constrained('courses')->restrictOnDelete();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('university_id')->unique();
            $table->string('national_id')->unique();
            $table->date('birth_date');
            $table->string('phone');
            $table->string('email')->nullable()->unique();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->enum('academic_year', ['1', '2', '3', '4', '5']);
            $table->string('photo')->nullable();
            $table->enum('status', ['active', 'suspended', 'graduated'])->default('active');
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('section_name');
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignId('instructor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->unsignedInteger('capacity');
            $table->timestamps();
        });

        Schema::create('student_section', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->date('registration_date');
            $table->unique(['section_id', 'student_id']);
            $table->index('student_id');
            $table->timestamps();
        });

        Schema::create('lectures', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('lecture_date');
            $table->time('lecture_time');
            $table->unsignedInteger('duration');
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignId('instructor_id')->constrained('users')->restrictOnDelete();
            $table->index('lecture_date');
            $table->timestamps();
        });

        Schema::create('attendance_status', function (Blueprint $table) {
            $table->id();
            $table->string('status_name')->unique();
            $table->timestamps();
        });

        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lecture_id')->constrained('lectures')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->enum('status', ['present', 'absent', 'late', 'excused']);
            $table->string('notes')->nullable();
            $table->dateTime('recorded_at');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->unique(['lecture_id', 'student_id']);
            $table->index('student_id');
            $table->timestamps();
        });

        Schema::create('exam_types', function (Blueprint $table) {
            $table->id();
            $table->string('type_name')->unique();
            $table->timestamps();
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_type_id')->constrained('exam_types')->restrictOnDelete();
            $table->date('exam_date');
            $table->time('exam_time');
            $table->unsignedInteger('duration');
            $table->unsignedInteger('max_grade');
            $table->unsignedInteger('min_grade');
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->string('room');
            $table->foreignId('lecture_id')->nullable()->constrained('lectures')->restrictOnDelete();
            $table->dateTime('released_at')->nullable();
            $table->index('exam_date');
            $table->timestamps();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->decimal('grade');
            $table->date('recorded_date');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->unique(['exam_id', 'student_id']);
            $table->index('student_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('exam_types');
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('attendance_status');
        Schema::dropIfExists('lectures');
        Schema::dropIfExists('student_section');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('students');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('users');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('departments');
    }
};
