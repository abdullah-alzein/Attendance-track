<?php

// Student name: __________ | University ID: __________

namespace Database\Seeders;

use App\Models\AttendanceStatus;
use App\Models\Course;
use App\Models\Department;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\Lecture;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (['admin', 'manager', 'clerk', 'student'] as $level) {
                $roles[$level] = Role::firstOrCreate(['role_name' => ucfirst($level)], ['level' => $level]);
                $abilities = $level === 'clerk' ? ['view', 'write'] : ($level === 'student' ? ['view'] : ['view', 'write', 'manage']);
                foreach ($abilities as $ability) {
                    Permission::firstOrCreate(['permission_name' => "$level.$ability"], ['role_id' => $roles[$level]->id, 'ability' => $ability]);
                }
            }
            $password = Hash::make('CampusDemo2026');
            foreach (['users' => 'User Management', 'courses' => 'Course Management', 'students' => 'Student Affairs', 'lectures' => 'Attendance Recording', 'exams' => 'Exam Affairs'] as $module => $title) {
                $dept = Department::firstOrCreate(['department_name' => $title], ['module' => $module]);
                $depts[$module] = $dept;
                foreach (['manager', 'clerk'] as $level) {
                    $this->account("$module.$level", $title.' '.ucfirst($level), $roles[$level], $dept, $password);
                }
            }
            $this->account('admin', 'System Administrator', $roles['admin'], $depts['users'], $password);
            $account = $this->account('student.demo', 'Lina Hassan', $roles['student'], $depts['students'], $password);
            $faculty = Department::firstOrCreate(['department_name' => 'Informatics Engineering']);
            $teacher = User::where('username', 'lectures.manager')->firstOrFail();
            $term = Semester::firstOrCreate(['semester_name' => 'Fall 2026'], ['start_date' => '2026-09-01', 'end_date' => '2027-01-31']);
            $course = Course::firstOrCreate(['course_code' => 'CS201'], ['course_name' => 'Web Programming', 'credit_hours' => 3, 'department_id' => $faculty->id, 'instructor_id' => $teacher->id, 'semester_id' => $term->id, 'academic_year' => 2]);
            $section = Section::firstOrCreate(['course_id' => $course->id, 'section_name' => 'Web Programming A'], ['instructor_id' => $teacher->id, 'semester_id' => $term->id, 'capacity' => 30]);
            $student = Student::firstOrCreate(['university_id' => 'AIU1001'], ['full_name' => $account->full_name, 'national_id' => '12345678901', 'birth_date' => '2004-04-12', 'phone' => '0991234567', 'department_id' => $faculty->id, 'academic_year' => '2', 'user_id' => $account->id]);
            if (! $student->sections()->whereKey($section->id)->exists()) {
                $student->sections()->attach($section->id, ['registration_date' => today()->toDateString()]);
            }
            $lecture = Lecture::firstOrCreate(['section_id' => $section->id, 'title' => 'Request validation'], ['lecture_date' => today()->toDateString(), 'lecture_time' => '09:00', 'duration' => 90, 'course_id' => $course->id, 'instructor_id' => $teacher->id]);
            foreach (['present', 'absent', 'late', 'excused'] as $status) {
                AttendanceStatus::firstOrCreate(['status_name' => $status]);
            }
            $lecture->attendance()->firstOrCreate(['student_id' => $student->id], ['recorded_at' => now(), 'status' => 'present', 'recorded_by' => $teacher->id]);
            foreach (['Midterm', 'Final', 'Practical', 'Oral'] as $type) {
                ExamType::firstOrCreate(['type_name' => $type]);
            }
            $exam = Exam::firstOrCreate(['section_id' => $section->id, 'exam_type_id' => ExamType::where('type_name', 'Practical')->value('id')], ['course_id' => $course->id, 'lecture_id' => $lecture->id, 'room' => 'Lab 2', 'exam_date' => today()->toDateString(), 'exam_time' => '11:00', 'duration' => 60, 'max_grade' => 100, 'min_grade' => 50]);
            $exam->grades()->firstOrCreate(['student_id' => $student->id], ['grade' => 84, 'recorded_date' => today()->toDateString(), 'recorded_by' => User::where('username', 'exams.clerk')->value('id')]);
        });
    }

    private function account($username, $name, $role, $department, $password)
    {
        return User::firstOrCreate(['username' => $username], ['email' => $username.'@campus.test', 'password' => $password, 'full_name' => $name, 'role_id' => $role->id, 'department_id' => $department->id, 'birth_date' => '1996-03-10', 'phone' => '0990000000']);
    }
}
