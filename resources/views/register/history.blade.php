{{-- Student name: __________ | University ID: __________ --}}
<div class="panel"><h2>Attendance</h2>@forelse($student->attendance()->with('lecture')->get() as $mark)<p>{{ $mark->lecture->lecture_date }} · {{ $mark->lecture->title }} · {{ ucfirst($mark->status) }}</p>@empty<p>No attendance recorded.</p>@endforelse</div>
@include('register.grades')
