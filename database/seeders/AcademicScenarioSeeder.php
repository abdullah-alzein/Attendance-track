<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Department;
use App\Models\ExamType;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AcademicScenarioSeeder extends Seeder
{
    private const COURSES = [
        1 => ['Programming Foundations', 'Digital Logic', 'Technical Writing'],
        2 => ['Algorithms and Complexity', 'Computer Architecture', 'Numerical Methods'],
        3 => ['Operating Systems', 'Embedded Systems', 'Computer Graphics'],
        4 => ['Distributed Systems', 'Wireless Networks', 'Information Retrieval'],
        5 => ['Cloud Infrastructure', 'Robotics Studio', 'Capstone Design'],
    ];

    private const STUDENTS = [
        1 => ['Maya Abbas', 'Omar Saad', 'Rana Khalil', 'Yazan Saleh', 'Leen Adnan', 'Karam Nasser'],
        2 => ['Nour Zidan', 'Adam Hamdan', 'Hala Najjar', 'Ali Daher', 'Jana Issa', 'Zaid Mansour'],
        3 => ['Farah Hariri', 'Tarek Eid', 'Dima Rahal', 'Sami Badr', 'Aya Darwish', 'Fadi Amin'],
        4 => ['Sara Qasim', 'Bilal Shami', 'Salma Mourad', 'Amir Fares', 'Hiba Jaber', 'Rami Mousa'],
        5 => ['Yara Haddad', 'Khaled Ali', 'Mira Salim', 'Jad Farhat', 'Lama Aziz', 'Layla Barakat'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $computing = Department::where('department_name', 'Informatics Engineering')->firstOrFail();
            $electronics = Department::firstOrCreate(['department_name' => 'Electronics Engineering']);
            $fall = Semester::where('semester_name', 'Fall 2026')->firstOrFail();
            $spring = Semester::firstOrCreate(['semester_name' => 'Spring 2027'], [
                'start_date' => '2027-02-01', 'end_date' => '2027-06-30',
            ]);
            $lead = User::where('username', 'lectures.manager')->firstOrFail();
            $assistant = User::where('username', 'lectures.clerk')->firstOrFail();
            $previous = null;

            foreach (self::COURSES as $year => [$core, $lab, $elective]) {
                $teacher = $year % 2 ? $lead : $assistant;
                $course = $this->course("SE{$year}01", $core, $year, $computing, $teacher, $fall, $previous);
                $previous = $course;
                $studio = $this->course("EE{$year}12", $lab, $year, $electronics, $assistant, $fall);
                $this->course("SE{$year}25", $elective, $year, $computing, $lead, $spring, $course);

                $students = [];
                foreach (self::STUDENTS[$year] as $index => $name) {
                    $department = $index === 3 ? $electronics : $computing;
                    $students[] = $this->student($year, $index, $name, $department);
                }

                $section = $this->section($course, 'A', $year % 2 ? 4 : 20);
                if ($section->wasRecentlyCreated) {
                    $this->populateSection($section, array_slice($students, 0, 4), $year);
                }
                $this->section($course, 'B', 15);
                $labSection = $this->section($studio, 'Lab', 12);
                if ($labSection->wasRecentlyCreated) {
                    $labSection->students()->attach([$students[0]->id, $students[3]->id], [
                        'registration_date' => today()->subDays(30)->toDateString(),
                    ]);
                }
            }
        });
    }

    private function course(string $code, string $name, int $year, Department $department,
        User $teacher, Semester $term, ?Course $prerequisite = null): Course
    {
        $course = Course::firstOrCreate(['course_code' => $code], [
            'course_name' => $name, 'academic_year' => $year,
            'department_id' => $department->id, 'instructor_id' => $teacher->id,
            'semester_id' => $term->id, 'prerequisite_id' => $prerequisite?->id,
            'credit_hours' => str_starts_with($code, 'EE') ? 2 : 3,
            'status' => str_ends_with($code, '25') && $year % 2 ? 'inactive' : 'active',
        ]);
        if ($course->course_name !== $name) {
            throw new \RuntimeException("Course code $code already belongs to another course.");
        }

        return $course;
    }

    private function student(int $year, int $index, string $name, Department $department): Student
    {
        $number = $year * 100 + $index + 1;
        $student = Student::firstOrCreate(['university_id' => "AIU90$number"], [
            'full_name' => $name, 'national_id' => "99000000$number",
            'phone' => "0990000$number", 'birth_date' => (2008 - $year).'-03-'.(10 + $index),
            'email' => $index === 4 ? null : "student$number@campus.test",
            'department_id' => $department->id, 'academic_year' => $year,
            'status' => $index === 5 ? ($year === 5 ? 'graduated' : 'suspended') : 'active',
        ]);
        if ($student->national_id !== "99000000$number") {
            throw new \RuntimeException("University ID AIU90$number already belongs to another student.");
        }
        if ($student->wasRecentlyCreated && $year === 5 && $index < 3) {
            $template = User::where('username', 'student.demo')->firstOrFail();
            $account = User::create([
                'username' => "student.$number", 'password' => Hash::make('CampusDemo2026'),
                'role_id' => $template->role_id, 'department_id' => $template->department_id,
                ...$student->only(['full_name', 'phone', 'email', 'birth_date']),
            ]);
            $student->update(['user_id' => $account->id]);
        }

        return $student;
    }

    private function section(Course $course, string $suffix, int $capacity): Section
    {
        return $course->sections()->firstOrCreate(['section_name' => "$course->course_name $suffix"], [
            'capacity' => $capacity, 'instructor_id' => $course->instructor_id,
            'semester_id' => $course->semester_id,
        ]);
    }

    private function populateSection(Section $section, array $students, int $year): void
    {
        $section->students()->attach(array_column($students, 'id'), ['registration_date' => today()->subDays(30)->toDateString()]);
        $attendance = [
            ['present', 'present', 'present', 'present'],
            ['absent', 'late', 'present', 'present'],
            ['absent', 'absent', 'excused', 'present'],
            ['absent', 'absent', 'absent', 'absent'],
        ];
        foreach (['Introduction', 'Workshop', 'Case study', 'Review'] as $week => $topic) {
            $date = today()->subDays(21 - 7 * $week);
            $lecture = $section->lectures()->create([
                'title' => $section->course->course_name.' - '.$topic,
                'lecture_date' => $date->toDateString(), 'lecture_time' => sprintf('%02d:00', 6 + 2 * $year),
                'duration' => 90, 'course_id' => $section->course_id, 'instructor_id' => $section->instructor_id,
            ]);
            foreach ($students as $index => $student) {
                $lecture->attendance()->create([
                    'student_id' => $student->id, 'status' => $attendance[$index][$week],
                    'recorded_at' => $week === 3 ? now() : $date->copy()->setTime(18, 0),
                    'recorded_by' => $section->instructor_id,
                ]);
            }
        }

        $recorder = User::where('username', 'exams.clerk')->firstOrFail();
        foreach (['Midterm' => -10, 'Practical' => -1, 'Final' => 7] as $type => $offset) {
            $exam = $section->exams()->create([
                'exam_type_id' => ExamType::where('type_name', $type)->firstOrFail()->id,
                'course_id' => $section->course_id, 'exam_date' => today()->addDays($offset)->toDateString(),
                'exam_time' => '10:00', 'room' => "Hall $year", 'duration' => 90,
                'max_grade' => 100, 'min_grade' => 50,
            ]);
            $scores = match ($type) {
                'Midterm' => [100, 50, 49.75, 0],
                'Practical' => [88.5, 76],
                'Final' => [],
            };
            foreach ($scores as $index => $score) {
                $exam->grades()->create([
                    'student_id' => $students[$index]->id, 'grade' => $score,
                    'recorded_date' => today()->addDays($offset)->toDateString(), 'recorded_by' => $recorder->id,
                ]);
            }
            if ($type === 'Midterm') {
                $exam->update(['released_at' => now()->subDays(9)]);
            }
        }
    }
}
