{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title','Final grade sheet')
@section('content')<h1>Final grade sheet</h1><p>{{ $student->full_name }} · {{ $student->university_id }}</p>@include('register.grades',['releasedOnly'=>true])
<button class="btn btn-primary" onclick="window.print()">Print grade sheet</button>@endsection
