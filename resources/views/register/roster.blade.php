{{-- Student name: __________ | University ID: __________ --}}
@php
$teaching = $teaching ?? false;
$exam = $teaching || $book->name==='exams';
$entries = ($exam ? $row->grades : $row->attendance)->keyBy('student_id');
@endphp
<div class="panel"><h2>{{ $exam ? 'Student grades' : 'Attendance register' }}</h2>
@if($exam && $row->released_at)<p>Released {{ $row->released_at }}</p>@endif
@forelse($row->section->students as $student)
@php
$entry=$entries->get($student->id);
$open=$book->allowed('write') && ($exam ? !$row->released_at : (!$entry || now()->lt(\Illuminate\Support\Carbon::parse($entry->recorded_at)->addDay())));
@endphp
<div class="border-top py-3"><strong>{{ $student->full_name }}</strong> · {{ $student->university_id }}
@if($exam && !$teaching && $book->allowed('manage')) · <a href="{{ route('academic.sheet',['exams',$student->id]) }}">Grade sheet</a>@endif
@if($open)
<form method="post" class="row g-2 align-items-end mt-1" action="{{ $teaching ? route('teaching.mark',[$book->name,$row->id,$student->id]) : ($exam ? route('academic.grade',[$row->id,$student->id]) : route('academic.mark',[$book->name,$row->id,$student->id])) }}">@csrf @method('PUT')
@if($exam)<label class="col-sm-4">Grade out of {{ $row->max_grade }}<input class="form-control" type="number" step=".01" min="0" max="{{ $row->max_grade }}" name="grade" value="{{ $entry?->grade }}" required></label>
@else<label class="col-sm-3">Attendance<select class="form-select" name="status" required><option value="">Select…</option>@foreach(['present','absent','late','excused'] as $status)<option @selected($entry?->status===$status)>{{ $status }}</option>@endforeach</select></label><label class="col-sm-5">Notes<input class="form-control" name="notes" maxlength="254" value="{{ $entry?->notes }}"></label>@endif
<div class="col-auto"><button class="btn btn-outline-primary">Save entry</button></div></form>
@else<p class="mb-0">{{ $exam ? ($entry?->grade ?? 'Unrecorded') : ($entry?->status ?? 'Unrecorded') }} {{ $entry?->notes }}</p>@endif</div>
@empty<p>No students enrolled.</p>@endforelse
@if($exam && !$teaching && !$row->released_at && $book->allowed('manage'))
<form method="post" data-confirm="Release these final grades to students?" action="{{ route('academic.release',['exams',$row->id]) }}">@csrf<button class="btn btn-primary">Release results</button></form>@endif</div>
