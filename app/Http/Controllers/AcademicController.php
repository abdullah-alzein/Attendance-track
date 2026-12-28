<?php

// Student name: __________ | University ID: __________

namespace App\Http\Controllers;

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
    public function dashboard(Request $request)
    {
        $user = $request->user();
        if ($user->role->level === 'student') {
            return redirect()->route('student.portal');
        }
        $module = $user->role->level === 'admin' ? 'users' : $user->department->module;
        abort_unless($module && $user->allows($module), 403);

        return redirect()->route('records.index', $module);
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

    public function instructorMark(Request $request, string $register, int $id, int $student)
    {
        abort_unless($register === 'lectures' && $request->user()->allows('lectures', 'write'), 403);

        return $this->saveEntry($request, false, $id, $student, true);
    }

    public function mark(Request $request, string $register, int $id, int $student)
    {
        abort_unless(in_array($register, ['lectures', 'exams']) && $request->user()->allows($register, 'write'), 403);

        return $this->saveEntry($request, $register === 'lectures', $id, $student, false);
    }

    private function saveEntry(Request $request, bool $lecture, int $id, int $student, bool $instructorOnly)
    {
        DB::transaction(function () use ($request, $lecture, $id, $student, $instructorOnly) {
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
                $data = $request->validate(['grade' => 'required|numeric|decimal:0,2|min:0|max:'.$event->max_grade]);
                if (! $row->exists) {
                    $row->recorded_date = today();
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
        $students = Student::withCount(['attendance', 'attendance as absent_count' => fn ($q) => $q->where('status', 'absent')])->orderBy('full_name')->get();

        return view('register.report', compact('students'));
    }

    public function portal(Request $request)
    {
        abort_unless($request->user()->role->level === 'student', 403);
        $student = $request->user()->students()->first();

        return view('register.portal', compact('student'));
    }

    public function sheet(Request $request, string $register, int $student)
    {
        abort_unless($register === 'exams' && $request->user()->allows('exams', 'manage'), 403);

        return view('register.sheet',['student' => Student::findOrFail($student)]);
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['record' => $message]);
    }
}
