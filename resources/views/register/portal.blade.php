{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title','Student dashboard')
@section('content')
@if(!$student)<h1>Student dashboard</h1><p>Your student record has not been linked. Contact Student Affairs with your university ID.</p>
@else
<header class="mb-4"><h1>Student dashboard</h1><p class="text-secondary">{{ $student->full_name }} &middot; {{ $student->university_id }}</p></header>
<dl class="row g-3 mb-4">
    @foreach(['Enrolled sections' => $student->sections->count(), 'Attendance records' => $student->attendance_count, 'Released grades' => $grades->count()] as $label => $count)
        <div class="col-6 col-md-4"><div class="panel h-100 mb-0">
            <dt class="small text-secondary">{{ $label }}</dt><dd class="display-6 fw-semibold mb-0">{{ $count }}</dd>
        </div></div>
    @endforeach
</dl>
@if($attendanceWarnings->isNotEmpty())<div class="alert alert-warning" role="alert"><h2 class="h5">Attendance warning</h2><ul class="mb-0">@foreach($attendanceWarnings as $warning)<li><strong>{{ $warning->course_name }} ({{ $warning->section_name }})</strong>: Your absence rate is {{ number_format($warning->absence_rate,1) }}%. If it stays at this level or increases, you may fail this subject.</li>@endforeach</ul></div>@endif
<div class="panel" tabindex="-1" id="sections"><h2>My sections and lectures</h2>@forelse($student->sections as $section)<h3 class="h6">{{ $section->section_name }}</h3>
@forelse($section->lectures as $lecture)<p>{{ $lecture->lecture_date }} · {{ $lecture->lecture_time }} · {{ $lecture->title }}</p>@empty<p>No lectures scheduled.</p>@endforelse
@empty<p>No section enrollments.</p>@endforelse</div>
@include('register.history',['releasedOnly'=>true]) @endif
@endsection
