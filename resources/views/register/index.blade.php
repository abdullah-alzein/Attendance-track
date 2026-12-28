{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title',str($book->name)->replace('_',' ')->title())
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4"><h1 class="m-0">@yield('title')</h1><div>
@if($book->name==='lectures' && $book->allowed('manage'))<a class="btn btn-outline-primary" href="{{ route('academic.report','lectures') }}">Absence report</a>@endif
@if($book->allowed('write'))<a class="btn btn-primary" href="{{ route('records.create',$book->name) }}">Add {{ str($book->name)->replace('_',' ')->singular() }}</a>@endif</div></div>
<form id="register-search" class="panel row g-3 mx-0" action="{{ route('records.index',$book->name) }}">
<label class="col-md-4">Search<input class="form-control" type="search" name="q" value="{{ request('q') }}"></label>
@foreach($filters as $field)
@if($field === $dateField)
    <div class="col-md-6">
        <div class="row g-2">
            <label class="col-6">From date
                <input class="form-control" type="date" name="date_from" value="{{ request('date_from', request($field)) }}">
            </label>
            <label class="col-6">To date
                <input class="form-control" type="date" name="date_to" value="{{ request('date_to', request($field)) }}">
            </label>
        </div>
    </div>
    @continue
@endif
@php($spec = $book->definition['fields'][$field] ?? '')
<label class="col-md-3">{{ str($field)->replace('_id','')->replace('_',' ')->title() }}
@if(str_contains($spec,'@') || str_starts_with($spec,'in:') || $field==='status')
<select class="form-select" name="{{ $field }}"><option value="">All</option>@foreach($book->options($field,$spec) as $value=>$label)<option value="{{ $value }}" @selected(request($field)==$value)>{{ $label }}</option>@endforeach</select>
@else<input class="form-control" type="{{ str_ends_with($field,'date')?'date':'number' }}" name="{{ $field }}" value="{{ request($field) }}">@endif</label>
@endforeach<div class="col-auto align-self-end"><button class="btn btn-outline-primary">Search</button></div></form>
<p id="search-message" role="status"></p><div id="register-grid" aria-live="polite">@include('register.grid')</div>
@if($book->name==='lectures' && $book->allowed('write'))
@php($teachingExams=\App\Models\Exam::with(['course','examType'])->whereHas('section',fn($q)=>$q->where('instructor_id',auth()->id()))->get())
@if($teachingExams->isNotEmpty())<div class="panel mt-4"><h2>Grades for my sections</h2>@foreach($teachingExams as $exam)<p><a href="{{ route('teaching.grades',['lectures',$exam->id]) }}">{{ $exam->course->course_name }} · {{ $exam->examType->type_name }} · {{ $exam->exam_date }}</a></p>@endforeach</div>@endif
@endif
@endsection
