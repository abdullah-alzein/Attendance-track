@extends('layouts.university')
@section('title', $title)
@section('content')
<header class="mb-4">
    <p class="text-secondary mb-1">{{ now()->format('l, F j, Y') }}</p>
    <h1>{{ $title }}</h1>
</header>
<dl class="row g-3 mb-4">
    @foreach($metrics as $label => $value)
        <div class="col-6 col-lg-3"><div class="panel h-100 mb-0">
            <dt class="small text-secondary">{{ $label }}</dt>
            <dd class="display-6 fw-semibold mb-0">{{ number_format($value) }}</dd>
        </div></div>
    @endforeach
</dl>
<div class="row g-4">
    @if($lectures !== null)
        <section class="col-12 {{ $exams !== null ? 'col-lg-6' : '' }}">
            <div class="panel h-100">
                <h2>Lecture schedule</h2>
                <p class="text-secondary">Today and upcoming</p>
                <ul class="list-group list-group-flush mb-3">
                    @forelse($lectures as $lecture)
                        <li class="list-group-item px-0">
                            <a class="fw-semibold" href="{{ route('records.show', ['lectures', $lecture->id]) }}">{{ $lecture->title }}</a>
                            <div class="small text-secondary">{{ $lecture->section->section_name }} &middot; {{ $lecture->lecture_date }} at {{ substr($lecture->lecture_time, 0, 5) }}</div>
                        </li>
                    @empty
                        <li class="list-group-item px-0">No lectures scheduled from today onward.</li>
                    @endforelse
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-primary" href="{{ route('records.index', 'lectures') }}">Open lecture register</a>
                    @if(auth()->user()->allows('lectures', 'manage'))
                        <a class="btn btn-outline-primary" href="{{ route('academic.report', 'lectures') }}">Absence report</a>
                    @endif
                </div>
            </div>
        </section>
    @endif
    @if($exams !== null)
        <section class="col-12 {{ $lectures !== null ? 'col-lg-6' : '' }}">
            <div class="panel h-100">
                <h2>Exam schedule</h2>
                <p class="text-secondary">Today and upcoming</p>
                <ul class="list-group list-group-flush mb-3">
                    @forelse($exams as $exam)
                        <li class="list-group-item px-0">
                            <a class="fw-semibold" href="{{ route('records.show', ['exams', $exam->id]) }}">{{ $exam->course->course_name }}</a>
                            <div class="small text-secondary">{{ $exam->section->section_name }} &middot; {{ $exam->exam_date }} at {{ substr($exam->exam_time, 0, 5) }} &middot; {{ $exam->room }}</div>
                        </li>
                    @empty
                        <li class="list-group-item px-0">No exams scheduled from today onward.</li>
                    @endforelse
                </ul>
                <a class="btn btn-primary" href="{{ route('records.index', 'exams') }}">Open exam register</a>
            </div>
        </section>
    @endif
</div>
@endsection
