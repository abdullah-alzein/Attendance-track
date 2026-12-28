@php
    $lectureId = old('lecture_id', $attendance?->lecture_id);
    $studentId = old('student_id', $attendance?->student_id);
    $status = old('status', $attendance?->status ?? 'present');
@endphp

<div class="form-group">
    <label for="lecture_id" class="form-label">Select Lecture</label>
    <select name="lecture_id" id="lecture_id" class="form-control" required
        @error('lecture_id') aria-invalid="true" aria-describedby="lecture-id-error" @enderror>
        <option value="">-- Select a lecture --</option>
        @foreach ($lectures as $lecture)
            <option value="{{ $lecture->id }}" @selected($lectureId == $lecture->id)>{{ $lecture->title }}</option>
        @endforeach
    </select>
    @error('lecture_id')
        <p class="field-error" id="lecture-id-error">{{ $message }}</p>
    @enderror
</div>

<div class="form-group">
    <label for="student_id" class="form-label">Student ID</label>
    <input type="number" name="student_id" id="student_id" class="form-control" min="1" required
        value="{{ is_scalar($studentId) ? $studentId : '' }}"
        @error('student_id') aria-invalid="true" aria-describedby="student-id-error" @enderror>
    @error('student_id')
        <p class="field-error" id="student-id-error">{{ $message }}</p>
    @enderror
</div>

<div class="form-group">
    <label for="status" class="form-label">Attendance Status</label>
    <select name="status" id="status" class="form-control" required
        @error('status') aria-invalid="true" aria-describedby="attendance-status-error" @enderror>
        <option value="">-- Select a status --</option>
        @foreach (['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late'] as $value => $label)
            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('status')
        <p class="field-error" id="attendance-status-error">{{ $message }}</p>
    @enderror
</div>
