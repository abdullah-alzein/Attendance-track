{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title','Student portal')
@section('content')
@if(!$student)<h1>Student portal</h1><p>Your student record has not been linked. Contact Student Affairs with your university ID.</p>
@else<h1>{{ $student->full_name }}</h1><p>{{ $student->university_id }}</p>
<div class="panel"><h2>My sections and lectures</h2>@forelse($student->sections()->with('lectures')->get() as $section)<h3 class="h6">{{ $section->section_name }}</h3>
@foreach($section->lectures as $lecture)<p>{{ $lecture->lecture_date }} · {{ $lecture->lecture_time }} · {{ $lecture->title }}</p>@endforeach
@empty<p>No section enrollments.</p>@endforelse</div>
@include('register.history',['releasedOnly'=>true]) @endif
@endsection
