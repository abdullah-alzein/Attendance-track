<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Exam;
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
        $this->seed();
    }

    private function loginAs(string $name)
    {
        return $this->post('/login', ['username' => $name, 'password' => 'CampusDemo2026'])->assertRedirect('/dashboard');
    }

    public function test_department_access_and_clerk_permissions(): void
    {
        $this->loginAs('lectures.clerk');
        $this->get('/dashboard')->assertRedirect('/lectures');
        $this->get('/lectures')->assertOk()->assertDontSee('Absence report');
        $this->get('/exams')->assertForbidden();
        $this->get('/lectures/absence-report')->assertForbidden();
        $this->delete('/lectures/1')->assertForbidden();
        User::where('username', 'lectures.clerk')->update(['status' => 'inactive']);
        auth()->forgetGuards();
        $this->get('/lectures')->assertRedirect('/login');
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

    public function test_enrollment_and_attendance_rules(): void
    {
        $this->loginAs('admin');
        $student = Student::firstOrFail();
        $section = Section::firstOrFail();
        $this->post("/students/$student->id/enroll", ['section_id' => $section->id, 'registration_date' => today()->toDateString()])->assertSessionHasErrors('record');
        $lecture = Lecture::firstOrFail();
        $url = "/lectures/$lecture->id/roster/$student->id";
        $this->put($url, ['status' => 'absent'])->assertSessionHasNoErrors();
        $this->get('/lectures/absence-report')->assertSee('Above limit');
        $this->travel(25)->hours();
        $this->put($url, ['status' => 'present'])->assertSessionHasErrors('record');
        $this->assertDatabaseHas('attendance', ['student_id' => $student->id, 'status' => 'absent']);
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
        $url = "/exams/$exam->id/roster/$student->id";
        $this->put($url, ['grade' => 101])->assertSessionHasErrors('grade');
        $this->put($url, ['grade' => 91])->assertSessionHasNoErrors();
        $this->delete("/exams/$exam->id")->assertSessionHasErrors('record');
        $this->post("/exams/$exam->id/release")->assertSessionHasNoErrors();
        $this->put($url, ['grade' => 50])->assertSessionHasErrors('record');
        $this->post('/logout');
        $this->loginAs('student.demo');
        $this->get('/student-portal')->assertOk()->assertSee('91');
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
            $response = $this->post("/$name", $data)->assertSessionHasNoErrors();
            $id = config("registers.$name.model")::latest('id')->value('id');
            $response->assertRedirect("/$name/$id");
            $field = config("registers.$name.label");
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
