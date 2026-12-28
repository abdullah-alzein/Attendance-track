<?php

// Student name: __________ | University ID: __________

namespace App\Http\Controllers;

use App\Http\Requests\GradeEntryRequest;
use App\Models\Exam;
use App\Models\Lecture;
use App\Models\Section;
use App\Models\Student;
use App\Support\Register;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicController extends Controller
{
    private const ABSENCE_LIMIT = 25;

    public function dashboard(Request $request)
    {
        $user = $request->user();
        if ($user->role->level === 'student') {
            return redirect()->route('student.portal');
        }
        $module = $user->role->level === 'admin' ? 'users' : $user->department->module;
        abort_unless($module && $user->allows($module), 403);

        $admin = $user->role->level === 'admin';
        if (! $admin && ! in_array($module, ['lectures', 'exams'], true)) {
            return redirect()->route('records.index', $module);
        }

        $title = $admin ? 'Admin dashboard' : ($module === 'lectures' ? 'Attendance dashboard' : 'Exam dashboard');
        $metrics = [];
        $lectures = $exams = null;
        if ($admin) {
            $metrics['Users'] = \App\Models\User::count();
            $metrics['Students'] = Student::count();
        }
        if ($user->allows('lectures')) {
            $metrics['Lectures today'] = Lecture::whereDate('lecture_date', today())->count();
            $lectures = Lecture::with('section')->whereDate('lecture_date', '>=', today())
                ->orderBy('lecture_date')->orderBy('lecture_time')->orderBy('id')->limit(5)->get();
        }
        if ($user->allows('exams')) {
            $metrics['Exams awaiting release'] = Exam::whereNull('released_at')->count();
            $exams = Exam::with('course', 'section')->whereDate('exam_date', '>=', today())
                ->orderBy('exam_date')->orderBy('exam_time')->orderBy('id')->limit(5)->get();
        }

        return view('dashboard', compact('title', 'metrics', 'lectures', 'exams'));
    }

    public function enroll(Request $request, string $register, int $id)
    {
        abort_unless($register === 'students' && $request->user()->allows('students', 'write'), 403);
        $data = $request->validate(['section_id' => 'required|integer|exists:sections,id', 'registration_date' => 'required|date|before_or_equal:today']);
        DB::transaction(function () use ($data, $id) {
            $student = Student::lockForUpdate()->findOrFail($id);
            $section = Section::lockForUpdate()->findOrFail($data['section_id']);
            if ($student->status !== 'active' || $section->course->status !== 'active') {
                $this->invalid('Enrollment requires an active student and course.');
            }
            if ($section->students()->whereKey($id)->exists()) {
                $this->invalid('This student is already enrolled.');
            }
            if ($section->students()->count() >= $section->capacity) {
                $this->invalid('This section is full.');
            }
            $student->sections()->attach($section->id, ['registration_date' => $data['registration_date']]);
        });

        return back()->with('success', 'Student enrolled.');
    }

    public function instructorGrades(Request $request, string $register, int $id)
    {
        abort_unless($register === 'lectures' && $request->user()->allows('lectures', 'write'), 403);
        $exam = Exam::findOrFail($id);
        abort_unless($exam->section->instructor_id == $request->user()->id, 403);

        return view('register.instructor', ['row' => $exam, 'book' => new Register('lectures')]);
    }

    public function instructorMark(GradeEntryRequest $request, string $register, int $id, int $student)
    {
        abort_unless($register === 'lectures' && $request->user()->allows('lectures', 'write'), 403);

        return $this->saveEntry($request, false, $id, $student, true, $request->validated());
    }

    public function recordGrade(GradeEntryRequest $request, int $id, int $student)
    {
        return $this->saveEntry($request, false, $id, $student, false, $request->validated());
    }

    public function mark(Request $request, string $register, int $id, int $student)
    {
        abort_unless($register === 'lectures' && $request->user()->allows('lectures', 'write'), 403);

        return $this->saveEntry($request, true, $id, $student, false);
    }

    private function saveEntry(Request $request, bool $lecture, int $id, int $student, bool $instructorOnly, ?array $gradeData = null)
    {
        DB::transaction(function () use ($request, $lecture, $id, $student, $instructorOnly, $gradeData) {
            $event = ($lecture ? Lecture::query() : Exam::query())->lockForUpdate()->findOrFail($id);
            if ($instructorOnly) {
                abort_unless($event->section->instructor_id == $request->user()->id, 403);
            }
            if (! $event->section->students()->whereKey($student)->exists()) {
                $this->invalid('Select an enrolled student.');
            }
            $relation = $lecture ? $event->attendance() : $event->grades();
            $row = $relation->firstOrNew(['student_id' => $student]);
            if ($lecture) {
                if ($row->exists && now()->gte(Carbon::parse($row->recorded_at)->addDay())) {
                    $this->invalid('The 24-hour editing period has ended.');
                }
                $data = $request->validate(['status' => 'required|in:present,absent,late,excused', 'notes' => 'nullable|string|max:254']);
                if (! $row->exists) {
                    $row->recorded_at = now();
                }
            } else {
                if ($event->released_at) {
                    $this->invalid('Released results are final.');
                }
                if (Carbon::parse($event->exam_date)->isFuture()) {
                    throw ValidationException::withMessages(['grade' => 'Grades cannot be entered before the exam date.']);
                }
                $data = $gradeData ?? $request->validate(['grade' => 'required|numeric|decimal:0,2|min:0']);
                if ((float) $data['grade'] > (float) $event->max_grade) {
                    throw ValidationException::withMessages(['grade' => 'The grade cannot exceed the exam maximum.']);
                }
                if (! $row->exists) {
                    $row->recorded_date = today()->toDateString();
                }
            }
            $row->fill($data);
            $row->recorded_by = $request->user()->id;
            $relation->save($row);
        });

        return back()->with('success', 'Entry saved.');
    }

    public function release(Request $request, string $register, int $id)
    {
        abort_unless($register === 'exams' && $request->user()->allows('exams', 'manage'), 403);
        DB::transaction(function () use ($id) {
            $exam = Exam::lockForUpdate()->findOrFail($id);
            if ($exam->released_at) {
                return;
            }
            $section = Section::lockForUpdate()->findOrFail($exam->section_id);
            if (! $exam->grades()->exists() || $section->students()->whereNotIn('students.id', $exam->grades()->select('student_id'))->exists()) {
                $this->invalid('Enter a grade for every enrolled student before releasing results.');
            }
            $exam->update(['released_at' => now()]);
        });

        return back()->with('success', 'Results released to student grade sheets.');
    }

    public function report(Request $request, string $register)
    {
        abort_unless($register === 'lectures' && $request->user()->allows('lectures', 'manage'), 403);
        $attendanceRates = $this->absenceRates();

        return view('register.report', ['attendanceRates' => $attendanceRates, 'absenceLimit' => self::ABSENCE_LIMIT]);
    }

    public function portal(Request $request)
    {
        abort_unless($request->user()->role->level === 'student', 403);
        $student = $request->user()->students()->withCount('attendance')->with(['sections.lectures' => fn ($query) => $query->orderBy('lecture_date')->orderBy('lecture_time')])->first();
        $attendanceWarnings = $student
            ? $this->absenceRates($student->id)->where('show_warning', true)->values()
            : collect();
        $grades = $student
            ? $this->releasedGrades($student)
            : collect();

        return view('register.portal', compact('student', 'attendanceWarnings', 'grades'));
    }

    public function sheet(Request $request, string $register, int $student)
    {
        abort_unless($register === 'exams' && $request->user()->allows('exams', 'manage'), 403);
        $student = Student::findOrFail($student);
        $grades = $this->releasedGrades($student);

        return view('register.sheet', compact('student', 'grades'));
    }

    private function releasedGrades(Student $student)
    {
        return $student->grades()
            ->with(['exam.course', 'exam.examType'])
            ->whereHas('exam', fn ($query) => $query->whereNotNull('released_at'))
            ->orderBy('recorded_date')
            ->get();
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['record' => $message]);
    }

    private function absenceRates(?int $studentId = null)
    {
        return DB::table('attendance')
            ->join('lectures', 'attendance.lecture_id', '=', 'lectures.id')
            ->join('sections', 'lectures.section_id', '=', 'sections.id')
            ->join('courses', 'sections.course_id', '=', 'courses.id')
            ->join('students', 'attendance.student_id', '=', 'students.id')
            ->when($studentId !== null, fn ($query) => $query->where('students.id', $studentId))
            ->select(
                'students.id as student_id',
                'students.full_name',
                'students.university_id',
                'courses.course_name',
                'courses.course_code',
                'sections.id as section_id',
                'sections.section_name'
            )
            ->selectRaw('COUNT(attendance.id) as recorded_count')
            ->selectRaw('SUM(CASE WHEN attendance.status = ? THEN 1 ELSE 0 END) as absent_count', ['absent'])
            ->groupBy(
                'students.id',
                'students.full_name',
                'students.university_id',
                'courses.course_name',
                'courses.course_code',
                'sections.id',
                'sections.section_name'
            )
            ->orderBy('students.full_name')
            ->orderBy('courses.course_code')
            ->orderBy('sections.section_name')
            ->get()
            ->map(function ($row) {
                $row->absence_rate = 100 * (int) $row->absent_count / (int) $row->recorded_count;
                $row->attendance_rate = 100 - $row->absence_rate;
                $row->show_warning = $row->absence_rate > self::ABSENCE_LIMIT;

                return $row;
            });
    }
}
