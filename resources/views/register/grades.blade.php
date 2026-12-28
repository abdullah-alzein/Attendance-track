{{-- Student name: __________ | University ID: __________ --}}
<div class="panel"><h2>{{ $releasedOnly ? 'Released grades' : 'Grades' }}</h2>
@forelse($student->grades()->with(['exam.course','exam.examType'])->when($releasedOnly,fn($q)=>$q->whereHas('exam',fn($exam)=>$exam->whereNotNull('released_at')))->get() as $grade)
<p>{{ $grade->exam->course->course_name }} · {{ $grade->exam->examType->type_name }} · {{ $grade->exam->exam_date }} · <strong>{{ $grade->grade }} / {{ $grade->exam->max_grade }}</strong></p>
@empty<p>No grades available.</p>@endforelse</div>
