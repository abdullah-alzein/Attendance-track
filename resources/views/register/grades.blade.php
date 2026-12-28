{{-- Student name: __________ | University ID: __________ --}}
<div class="panel" tabindex="-1" id="grades"><h2>{{ $releasedOnly ? 'Released grades' : 'Grades' }}</h2>
@forelse($grades as $grade)
<p>{{ $grade->exam->course->course_name }} · {{ $grade->exam->examType->type_name }} · {{ $grade->exam->exam_date }} · <strong>{{ $grade->grade }} / {{ $grade->exam->max_grade }}</strong> · Passing grade {{ $grade->exam->min_grade }} · <strong>{{ $grade->isPassing() ? 'Pass' : 'Fail' }}</strong></p>
@empty<p>No grades available.</p>@endforelse</div>
