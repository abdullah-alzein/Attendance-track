<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\Lecture;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UniversityWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CoreSeeder::class);
    }

    private function loginAs(string $name)
    {
        return $this->post('/login', ['username' => $name, 'password' => 'CampusDemo2026'])->assertRedirect('/dashboard');
    }

    public function test_academic_scenarios_are_repeatable_and_visible_to_students(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('students', 31);
        $this->assertDatabaseCount('courses', 16);
        $this->assertDatabaseCount('student_section', 31);
        $this->assertDatabaseCount('attendance', 81);
        $this->assertDatabaseCount('grades', 31);
        $this->loginAs('student.502');
        $this->get('/student-portal')->assertOk()->assertSee('Cloud Infrastructure')
            ->assertSee('Pass')->assertDontSee('Attendance warning')->assertDontSee('Practical');
        $this->post('/logout');
        $this->loginAs('student.503');
        $this->get('/student-portal')->assertOk()->assertSee('50.0%')->assertSee('Fail');
    }

    public function test_department_access_and_clerk_permissions(): void
    {
        $this->loginAs('lectures.clerk');
        $this->get('/dashboard')->assertOk()->assertSee('Attendance dashboard')->assertDontSee('Exam schedule')->assertDontSee('Absence report');
        $this->get('/lectures')->assertOk()->assertDontSee('Absence report');
        $this->get('/exams')->assertForbidden();
        $this->get('/lectures/absence-report')->assertForbidden();
        $this->delete('/lectures/1')->assertForbidden();
        User::where('username', 'lectures.clerk')->update(['status' => 'inactive']);
        auth()->forgetGuards();
        $this->get('/lectures')->assertRedirect('/login');
    }

    public function test_exam_admin_and_student_dashboard_content(): void
    {
        $this->loginAs('exams.clerk');
        $this->get('/dashboard')->assertOk()->assertSee('Exam dashboard')->assertSee('Exam schedule')->assertDontSee('Lecture schedule');
        $this->post('/logout');

        $this->loginAs('admin');
        $this->get('/dashboard')->assertOk()->assertSee('Admin dashboard')->assertSee('Lecture schedule')->assertSee('Exam schedule');
        $this->post('/logout');

        $this->loginAs('student.demo');
        $this->followingRedirects()->get('/dashboard')->assertOk()->assertSee('Student dashboard')->assertSee('Enrolled sections')->assertSee('Released grades');
    }

    public function test_all_registers_render_and_filter(): void
    {
        $this->loginAs('admin');
        foreach (config('registers') as $key => $def) {
            $id = $def['model']::firstOrFail()->id;
            $this->get("/$key")->assertOk();
            $this->get("/$key/create")->assertOk();
            $this->get("/$key/$id")->assertOk();
            $this->get("/$key/$id/edit")->assertOk();
            $this->get("/$key?q=zzzzzz", ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('No matching records.');
        }
    }

    public function test_lecture_requires_the_course_instructor(): void
    {
        $this->loginAs('lectures.clerk');
        $lecture = Lecture::firstOrFail();
        $data = $lecture->only(['title', 'lecture_date', 'duration', 'section_id', 'course_id']);
        $data['lecture_time'] = '15:00';
        $data['instructor_id'] = User::where('username', 'lectures.clerk')->value('id');
        $this->post('/lectures', $data)->assertSessionHasErrors('instructor_id');
        $this->put("/lectures/$lecture->id", $data)->assertSessionHasErrors('instructor_id');
        $data['instructor_id'] = $lecture->course->instructor_id;
        $this->post('/lectures', $data)->assertSessionHasNoErrors();
    }

    public function test_age_name_and_course_code_limits(): void
    {
        $this->loginAs('admin');
        $teacher = User::where('username', 'lectures.manager')->firstOrFail();
        $this->post('/users', [
            'department_id' => $teacher->department_id,
            'birth_date' => today()->subYearsNoOverflow(61)->toDateString(),
            'full_name' => 'Teacher 1',
        ])->assertSessionHasErrors(['birth_date', 'full_name']);
        $this->post('/students', [
            'birth_date' => today()->subYearsNoOverflow(17)->toDateString(),
            'full_name' => 'Student 2',
        ])->assertSessionHasErrors(['birth_date', 'full_name']);
        $this->post('/courses', ['course_code' => '123-ABC'])->assertSessionHasErrors('course_code');
    }

    public function test_enrollment_and_attendance_rules(): void
    {
        $this->loginAs('admin');
        $student = Student::firstOrFail();
        $section = Section::firstOrFail();
        $this->post("/students/$student->id/enroll", ['section_id' => $section->id, 'registration_date' => today()->toDateString()])->assertSessionHasErrors('record');
        $lecture = Lecture::firstOrFail();
        $url = "/lectures/$lecture->id/roster/$student->id";
        $notes = str_repeat('n', 254);
        $this->put($url, ['status' => 'absent', 'notes' => $notes])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance', ['student_id' => $student->id, 'notes' => $notes]);
        $this->put($url, ['status' => 'absent', 'notes' => $notes.'n'])->assertSessionHasErrors('notes');
        $this->get('/lectures/absence-report')->assertSee('may fail this subject');
        $this->travel(25)->hours();
        $this->put($url, ['status' => 'present'])->assertSessionHasErrors('record');
        $this->assertDatabaseHas('attendance', ['student_id' => $student->id, 'status' => 'absent']);
    }

    public function test_absence_warning_requires_more_than_25_percent_and_shows_to_student(): void
    {
        $this->loginAs('admin');
        $student = Student::firstOrFail();
        $section = Section::firstOrFail();
        $teacher = User::where('username', 'lectures.manager')->firstOrFail();
        $student->attendance()->firstOrFail()->update(['status' => 'absent']);

        foreach (['present', 'present', 'present'] as $index => $status) {
            $lecture = Lecture::create([
                'title' => 'Attendance threshold '.$index,
                'lecture_date' => today()->toDateString(),
                'lecture_time' => sprintf('%02d:00', 12 + $index),
                'duration' => 60,
                'section_id' => $section->id,
                'course_id' => $section->course_id,
                'instructor_id' => $teacher->id,
            ]);
            $lecture->attendance()->create([
                'student_id' => $student->id,
                'status' => $status,
                'recorded_at' => now(),
                'recorded_by' => $teacher->id,
            ]);
        }

        $this->get('/lectures/absence-report')->assertSee('75.0%')->assertSee('25.0%')->assertDontSee('may fail this subject');
        $lecture = Lecture::create([
            'title' => 'Attendance above threshold',
            'lecture_date' => today()->toDateString(),
            'lecture_time' => '17:00',
            'duration' => 60,
            'section_id' => $section->id,
            'course_id' => $section->course_id,
            'instructor_id' => $teacher->id,
        ]);
        $lecture->attendance()->create([
            'student_id' => $student->id,
            'status' => 'absent',
            'recorded_at' => now(),
            'recorded_by' => $teacher->id,
        ]);

        $this->get('/lectures/absence-report')
            ->assertSee('may fail this subject')
            ->assertSee('40.0%');
        $this->post('/logout');
        $this->loginAs('student.demo');
        $this->get('/student-portal')
            ->assertSee('Attendance warning')
            ->assertSee('Web Programming')
            ->assertSee('40.0%')
            ->assertSee('you may fail this subject');
    }

    public function test_grading_and_student_release(): void
    {
        $exam = Exam::firstOrFail();
        $student = Student::firstOrFail();
        $this->loginAs('student.demo');
        $this->get('/student-portal')->assertOk()->assertSee('No grades available.');
        $this->get('/exams')->assertForbidden();
        $this->post('/logout');
        $this->loginAs('exams.manager');
        $url = "/exams/$exam->id/grades/$student->id";
        $this->put($url, ['grade' => 101])->assertSessionHasErrors('grade');
        $this->put($url, ['grade' => 91])->assertSessionHasNoErrors();
        $this->put("/exams/$exam->id/roster/$student->id", ['grade' => 91])->assertForbidden();
        $this->delete("/exams/$exam->id")->assertSessionHasErrors('record');
        $this->post("/exams/$exam->id/release")->assertSessionHasNoErrors();
        $this->get("/exams/grade-sheets/$student->id")
            ->assertOk()
            ->assertSee('Passing grade')
            ->assertSee('Pass')
            ->assertDontSee('Course total');
        $this->put($url, ['grade' => 50])->assertSessionHasErrors('record');
        $this->post('/logout');
        $this->loginAs('student.demo');
        $this->get('/student-portal')->assertOk()->assertSee('91')->assertSee('Pass');
    }

    public function test_exam_grades_use_recorded_date_and_cannot_precede_exam_date(): void
    {
        $exam = Exam::firstOrFail();
        $section = $exam->section;
        $student = Student::create([
            'full_name' => 'Grade Entry Student',
            'university_id' => 'AIU-GRADE-1',
            'national_id' => '99887766554',
            'birth_date' => '2000-01-01',
            'phone' => '0991111111',
            'academic_year' => 2,
            'department_id' => $section->course->department_id,
        ]);
        $this->loginAs('exams.clerk');

        $this->put("/exams/$exam->id/grades/$student->id", ['grade' => '84.50'])
            ->assertSessionHasErrors('record');
        $this->assertDatabaseMissing('grades', ['exam_id' => $exam->id, 'student_id' => $student->id]);
        $student->sections()->attach($section->id, ['registration_date' => today()->toDateString()]);
        $this->put("/exams/$exam->id/grades/$student->id", ['grade' => '84.50'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('grades', [
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'grade' => 84.5,
            'recorded_date' => today()->toDateString(),
        ]);
        $this->put("/exams/$exam->id/grades/$student->id", ['grade' => '85.00'])->assertSessionHasNoErrors();
        $this->assertSame(1, $student->grades()->where('exam_id', $exam->id)->count());

        $exam->update(['exam_date' => today()->addDay()->toDateString()]);
        $this->put("/exams/$exam->id/grades/$student->id", ['grade' => '85.00'])
            ->assertSessionHasErrors('grade');
        $this->assertDatabaseHas('grades', ['exam_id' => $exam->id, 'student_id' => $student->id, 'grade' => 85]);
    }

    public function test_released_grade_sheet_shows_fail_below_exam_minimum(): void
    {
        $exam = Exam::firstOrFail();
        $student = Student::firstOrFail();
        $exam->update(['min_grade' => 85]);

        $this->loginAs('exams.manager');
        $this->post("/exams/$exam->id/release")->assertSessionHasNoErrors();
        $this->get("/exams/grade-sheets/$student->id")
            ->assertOk()
            ->assertSee('Fail')
            ->assertDontSee('Course total');
        $this->post('/logout');
        $this->loginAs('student.demo');
        $this->get('/student-portal')->assertSee('Fail');
    }

    public function test_schedule_search_includes_both_date_limits_and_rejects_reversed_ranges(): void
    {
        $this->loginAs('admin');
        $today = today()->toDateString();
        $before = today()->subDay()->toDateString();
        $after = today()->addDay()->toDateString();
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

        foreach (['lectures', 'exams'] as $register) {
            $this->get("/$register?date_from=$before&date_to=$today", $ajax)->assertOk()->assertSee($today);
            $this->get("/$register?date_from=$today&date_to=$after", $ajax)->assertOk()->assertSee($today);
            $this->get("/$register?date_from=$today&date_to=$today", $ajax)->assertOk()->assertSee($today);
            $this->get("/$register?date_from=$after", $ajax)->assertOk()->assertSee('No matching records.');
            $this->get("/$register?date_to=$before", $ajax)->assertOk()->assertSee('No matching records.');
            $this->getJson("/$register?date_from=$after&date_to=$before")->assertUnprocessable()->assertJsonValidationErrors('date_to');
        }
    }

    public function test_exam_search_combines_filters_for_ajax_grid(): void
    {
        $this->loginAs('admin');
        $exam = Exam::firstOrFail();
        $otherType = ExamType::where('id', '!=', $exam->exam_type_id)->firstOrFail();
        Exam::create([
            'exam_type_id' => $otherType->id,
            'exam_date' => $exam->exam_date,
            'exam_time' => $exam->exam_time,
            'duration' => $exam->duration,
            'max_grade' => $exam->max_grade,
            'min_grade' => $exam->min_grade,
            'section_id' => $exam->section_id,
            'course_id' => $exam->course_id,
            'room' => 'Other filter room',
        ]);
        $query = http_build_query([
            'exam_type_id' => $exam->exam_type_id,
            'section_id' => $exam->section_id,
            'exam_date' => $exam->exam_date,
            'course_id' => $exam->course_id,
        ]);

        $this->get("/exams?$query", ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Lab 2')
            ->assertDontSee('Other filter room');
    }

    public function test_exam_type_management_is_manager_only_and_used_types_cannot_be_deleted(): void
    {
        $exam = Exam::firstOrFail();
        $this->loginAs('exams.clerk');
        $this->get('/exam_types')->assertForbidden();
        $this->delete("/exam_types/$exam->exam_type_id")->assertForbidden();
        $this->delete("/exams/$exam->id")->assertForbidden();

        $this->post('/logout');
        $this->loginAs('exams.manager');
        $this->delete("/exam_types/$exam->exam_type_id")->assertSessionHasErrors('record');
        $this->post('/exam_types', ['type_name' => str_repeat('T', 50)])->assertSessionHasNoErrors();
        $this->post('/exam_types', ['type_name' => str_repeat('U', 51)])->assertSessionHasErrors('type_name');
    }

    public function test_exam_validation_supports_decimal_limits_and_specified_bounds(): void
    {
        $this->loginAs('admin');
        $section = Section::firstOrFail();
        $course = Course::firstOrFail();
        $typeId = Exam::firstOrFail()->exam_type_id;
        $otherCourse = Course::create([
            'course_name' => 'Validation Test Course',
            'course_code' => 'CS999',
            'credit_hours' => 3,
            'department_id' => $course->department_id,
            'instructor_id' => $course->instructor_id,
            'semester_id' => $course->semester_id,
            'academic_year' => 1,
        ]);
        $data = [
            'exam_type_id' => $typeId,
            'exam_date' => today()->toDateString(),
            'exam_time' => '14:00',
            'duration' => 1441,
            'max_grade' => '99.75',
            'min_grade' => '0.01',
            'section_id' => $section->id,
            'course_id' => $section->course_id,
            'room' => str_repeat('R', 50),
        ];

        $this->post('/exams', $data)->assertSessionHasNoErrors();
        $exam = Exam::where('room', $data['room'])->firstOrFail();
        $this->assertDatabaseHas('exams', [
            'id' => $exam->id,
            'max_grade' => '99.75',
            'min_grade' => '0.01',
            'duration' => 1441,
            'course_id' => $section->course_id,
        ]);

        $invalid = $data;
        $invalid['min_grade'] = '0';
        $invalid['room'] = str_repeat('R', 51);
        $this->post('/exams', $invalid)->assertSessionHasErrors(['min_grade', 'room']);

        $invalid = $data;
        $invalid['course_id'] = $otherCourse->id;
        $this->post('/exams', $invalid)->assertSessionHasErrors('course_id');
    }

    public function test_exam_maximum_cannot_be_lowered_below_a_recorded_grade(): void
    {
        $this->loginAs('admin');
        $exam = Exam::firstOrFail();
        $this->assertDatabaseHas('grades', ['exam_id' => $exam->id, 'grade' => 84]);

        $this->put("/exams/$exam->id", [
            'exam_type_id' => $exam->exam_type_id,
            'exam_date' => $exam->exam_date,
            'exam_time' => substr((string) $exam->exam_time, 0, 5),
            'duration' => $exam->duration,
            'max_grade' => '80.00',
            'min_grade' => '50.00',
            'section_id' => $exam->section_id,
            'course_id' => $exam->course_id,
            'room' => $exam->room,
        ])->assertSessionHasErrors('max_grade');

        $this->assertDatabaseHas('exams', ['id' => $exam->id, 'max_grade' => 100]);
    }

    public function test_create_edit_and_delete_across_the_five_registers(): void
    {
        $this->loginAs('admin');
        $course = Course::firstOrFail();
        $section = Section::firstOrFail();
        $exam = Exam::firstOrFail();
        $teacher = User::where('username', 'lectures.manager')->firstOrFail();
        $records = [
            'users' => ['full_name' => 'Test Clerk', 'username' => 'test.clerk', 'email' => 'clerk@example.test', 'password' => 'Example123', 'password_confirmation' => 'Example123', 'phone' => '0999999999', 'birth_date' => '1990-01-01', 'role_id' => User::where('username', 'users.clerk')->value('role_id'), 'department_id' => $teacher->department_id],
            'courses' => ['course_name' => 'Data Structures', 'course_code' => 'CS202', 'credit_hours' => 4, 'academic_year' => 2, 'semester_id' => $course->semester_id, 'department_id' => $course->department_id, 'instructor_id' => $teacher->id],
            'students' => ['full_name' => 'Nora Ali', 'university_id' => 'AIU999', 'national_id' => '55555555555', 'birth_date' => '2000-01-01', 'phone' => '0998888888', 'academic_year' => 2, 'department_id' => $course->department_id],
            'lectures' => ['title' => 'Request routing', 'lecture_date' => today()->toDateString(), 'lecture_time' => '12:00', 'duration' => 60, 'course_id' => $course->id, 'section_id' => $section->id, 'instructor_id' => $teacher->id],
            'exams' => ['room' => 'Lab 8', 'exam_type_id' => $exam->exam_type_id, 'exam_date' => today()->toDateString(), 'exam_time' => '12:00', 'duration' => 60, 'max_grade' => 80, 'min_grade' => 40, 'course_id' => $course->id, 'section_id' => $section->id],
        ];
        foreach ($records as $name => $data) {
            if (isset($data['academic_year'])) {
                $data['academic_year'] = 6;
                $this->post("/$name", $data)->assertSessionHasErrors('academic_year');
                $data['academic_year'] = 5;
            }
            $response = $this->post("/$name", $data)->assertSessionHasNoErrors();
            $id = config("registers.$name.model")::latest('id')->value('id');
            $response->assertRedirect("/$name/$id");
            $field = config("registers.$name.label");
            if (isset($data['academic_year'])) {
                $this->assertDatabaseHas($name, ['id' => $id, 'academic_year' => 5]);
                $this->get("/$name?academic_year=5")->assertOk()->assertSee($data[$field]);
                $this->get("/$name?academic_year=4")->assertDontSee($data[$field]);
            }
            $data[$field] .= ' Updated';
            $this->put("/$name/$id", $data)->assertSessionHasNoErrors()->assertRedirect("/$name/$id");
            $this->get("/$name/$id")->assertSee($data[$field]);
            $this->delete("/$name/$id")->assertSessionHasNoErrors()->assertRedirect("/$name");
            $this->assertDatabaseMissing($name, ['id' => $id]);
        }
    }

    public function test_login_throttle_and_inactive_accounts(): void
    {
        $user = User::where('username', 'courses.clerk')->firstOrFail();
        $user->update(['status' => 'inactive']);
        $this->post('/login', ['username' => $user->username, 'password' => 'CampusDemo2026'])->assertSessionHasErrors(['username' => 'Your account is inactive.']);
        $user->update(['status' => 'active']);
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['username' => $user->username, 'password' => 'incorrect'])->assertSessionHasErrors('username');
        }
        $this->post('/login', ['username' => $user->username, 'password' => 'CampusDemo2026'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->loginAs($user->username);
    }

    public function test_instructor_grading_is_limited_to_assigned_sections(): void
    {
        $exam = Exam::firstOrFail();
        $student = Student::firstOrFail();
        $url = "/lectures/teaching/exams/$exam->id";
        $this->loginAs('lectures.clerk');
        $this->get($url)->assertForbidden();
        $this->put("$url/$student->id", ['grade' => 18])->assertForbidden();
        $this->post('/logout');
        $this->loginAs('lectures.manager');
        $this->get($url)->assertOk()->assertDontSee('Release results');
        $this->put("$url/$student->id", ['grade' => 77])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('grades', ['exam_id' => $exam->id, 'student_id' => $student->id, 'grade' => 77]);
    }
}
