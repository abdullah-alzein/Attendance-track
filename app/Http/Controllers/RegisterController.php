<?php

// Student name: __________ | University ID: __________

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\Course;
use App\Models\Department;
use App\Models\Lecture;
use App\Models\Section;
use App\Support\Register;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function index(Request $request, string $register)
    {
        $book = new Register($register);
        abort_unless($book->allowed('view'), 403);
        $query = $book->query();
        $filters = $book->definition['filters'];
        $rules = array_fill_keys([...$filters, 'q'], 'nullable|string|max:255');
        if (isset($rules['academic_year'])) {
            $rules['academic_year'] = 'nullable|'.$book->definition['fields']['academic_year'];
        }
        $dateField = match ($register) {
            'lectures' => 'lecture_date',
            'exams' => 'exam_date',
            default => null,
        };
        if ($dateField) {
            $rules[$dateField] = $rules['date_from'] = 'nullable|date_format:Y-m-d';
            $rules['date_to'] = 'nullable|date_format:Y-m-d';
            if ($request->filled('date_from')) {
                $rules['date_to'] .= '|after_or_equal:date_from';
            }
        }
        $request->validate($rules, [
            'date_to.after_or_equal' => 'The end date must be on or after the start date.',
        ]);
        if ($dateField && $request->filled('date_from')) {
            $query->where($dateField, '>=', $request->input('date_from'));
        }
        if ($dateField && $request->filled('date_to')) {
            $query->where($dateField, '<=', $request->input('date_to'));
        }
        foreach ($filters as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }
        if ($request->filled('q')) {
            $columns = array_intersect(['full_name', 'username', 'email', 'course_name', 'course_code', 'university_id', 'national_id', 'title', 'room'], array_keys($book->fields()));
            $query->where(function ($q) use ($columns, $book, $request) {
                foreach ($columns ?: [$book->definition['label']] as $column) {
                    $q->orWhere($column, 'like', '%'.$request->input('q').'%');
                }
            });
        }
        $rows = $query->latest('id')->paginate(24)->withQueryString();

        return view($request->ajax() ? 'register.grid' : 'register.index', compact('book', 'rows', 'filters', 'dateField'));
    }

    public function form(string $register, ?int $id = null)
    {
        $book = new Register($register);
        $row = $id ? $book->query()->findOrFail($id) : $book->query()->make();
        abort_unless($book->allowed('write') && (! $id || $book->editable($row)), 403);

        $instructors = $register === 'lectures' ? Course::pluck('instructor_id', 'id') : [];
        $teachingDepartments = $register === 'users' ? Department::where('module', 'lectures')->pluck('id')->all() : [];

        return view('register.form', compact('book', 'row', 'instructors', 'teachingDepartments'));
    }

    public function save(RegisterRequest $request, string $register, ?int $id = null)
    {
        $book = new Register($register);
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $photo = $request->file('photo');
        unset($data['photo']);
        $newPhoto = null;
        $oldPhoto = null;
        try {
            $row = DB::transaction(function () use ($book, $id, $data, $photo, &$newPhoto, &$oldPhoto) {
                $row = $id ? $book->query()->lockForUpdate()->findOrFail($id) : $book->query()->make();
                abort_if($id && ! $book->editable($row), 403);
                $data = $this->validateLinks($book, $row, $data);
                if ($photo) {
                    $oldPhoto = $row->photo;
                    $data['photo'] = $newPhoto = $photo->store('photos', 'public');
                }
                $row->fill($data)->save();

                return $row;
            });
        } catch (\Throwable $e) {
            if ($newPhoto) {
                Storage::disk('public')->delete($newPhoto);
            }
            if ($e instanceof QueryException && str_starts_with($e->getCode(), '23')) {
                throw ValidationException::withMessages(['record' => 'A unique value or linked record changed. Review the form.']);
            }
            throw $e;
        }
        if ($oldPhoto) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()->route('records.show', [$register, $row->id])->with('success', 'Record saved.');
    }

    private function validateLinks(Register $book, $row, array $data): array
    {
        $fail = fn ($field, $message) => throw ValidationException::withMessages([$field => $message]);
        if ($book->name === 'courses') {
            $next = $data['prerequisite_id'] ?? null;
            $seen = [$row->id => true];
            while ($next) {
                if (isset($seen[$next])) {
                    $fail('prerequisite_id', 'Prerequisites cannot form a cycle.');
                }
                $seen[$next] = true;
                $next = Course::whereKey($next)->lockForUpdate()->value('prerequisite_id');
            }
        }
        if ($book->name === 'sections' && $row->exists) {
            if ($data['capacity'] < $row->students()->count()) {
                $fail('capacity', 'Capacity is below current enrollment.');
            }
            if ($row->course_id != $data['course_id'] && ($row->lectures()->exists() || $row->exams()->exists())) {
                $fail('course_id', 'This section already has lectures or exams.');
            }
        }
        if (in_array($book->name, ['lectures', 'exams'])) {
            $section = Section::lockForUpdate()->findOrFail($data['section_id']);
            if ($section->course_id != $data['course_id']) {
                $fail('course_id', 'Select the course taught in this section.');
            }
            if ($book->name === 'lectures') {
                $course = Course::lockForUpdate()->findOrFail($section->course_id);
                if ($course->instructor_id != $data['instructor_id']) {
                    $fail('instructor_id', 'Select the instructor assigned to this course.');
                }
            }
            if ($book->name === 'exams') {
                $data['course_id'] = $section->course_id;
            }
            if ($row->exists && $row->section_id != $section->id) {
                $linked = $book->name === 'exams' ? $row->grades()->exists() : ($row->attendance()->exists() || $row->exams()->exists());
                if ($linked) {
                    $fail('section_id', 'This section has linked records.');
                }
            }
        }
        if ($book->name === 'exams') {
            if ($row->released_at) {
                $fail('record', 'Released exams are final.');
            }
            if ($row->exists && $row->grades()->where('grade', '>', $data['max_grade'])->exists()) {
                $fail('max_grade', 'A recorded grade exceeds this maximum.');
            }
            if (! empty($data['lecture_id']) && ! Lecture::whereKey($data['lecture_id'])->where('section_id', $data['section_id'])->exists()) {
                $fail('lecture_id', 'Choose a lecture from this section.');
            }
        }
        if ($book->name === 'roles' && $row->exists && $row->level !== $data['level'] && $row->users()->exists()) {
            $fail('level', 'An assigned role must keep its access level.');
        }
        if ($book->name === 'users' && $row->exists && $row->role->level === 'admin' && $row->role_id != $data['role_id']) {
            $fail('role_id', 'Keep the administrator role on this account.');
        }

        return $data;
    }

    public function show(string $register, int $id)
    {
        $book = new Register($register);
        abort_unless($book->allowed('view'), 403);
        $row = $book->query()->findOrFail($id);
        $grades = $register === 'students'
            ? $row->grades()->with(['exam.course', 'exam.examType'])->orderBy('recorded_date')->get()
            : collect();

        return view('register.show', compact('book', 'row', 'grades'));
    }

    public function status(Request $request, string $register, int $id)
    {
        $book = new Register($register);
        abort_unless(in_array($register, ['users', 'students', 'courses']) && $book->allowed('manage'), 403);
        $row = $book->query()->findOrFail($id);
        abort_unless($book->editable($row) && ! ($register === 'users' && ($row->id === auth()->id() || $row->role->level === 'admin')), 403);
        $data = $request->validate(['status' => ['required', Rule::in($book->options('status', ''))]]);
        $row->update($data);

        return back()->with('success', 'Status updated.');
    }

    public function destroy(string $register, int $id)
    {
        $book = new Register($register);
        abort_unless($book->allowed('manage'), 403);
        $row = $book->query()->findOrFail($id);
        abort_unless($book->editable($row), 403);
        abort_if($register === 'users' && ($id === auth()->id() || $row->role->level === 'admin'), 403);
        try {
            DB::transaction(function () use ($row, $register) {
                if ($register === 'lectures') {
                    $lecture = Lecture::lockForUpdate()->findOrFail($row->id);
                    if ($lecture->exams()->whereHas('grades')->exists()) {
                        throw ValidationException::withMessages(['record' => 'This lecture is linked to recorded grades.']);
                    }
                    $lecture->exams()->update(['lecture_id' => null]);
                    $lecture->attendance()->delete();
                }
                $row->delete();
            });
        } catch (QueryException $e) {
            if (! str_starts_with($e->getCode(), '23')) {
                throw $e;
            }

            return back()->withErrors(['record' => 'This record is linked to other university records and cannot be deleted.']);
        }
        if ($row->photo) {
            Storage::disk('public')->delete($row->photo);
        }

        return redirect()->route('records.index',$register)->with('success','Record deleted.');
    }
}
