{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title','Section grades')
@section('content')<h1>{{ $row->course->course_name }} · {{ $row->examType->type_name }}</h1><p>{{ $row->section->section_name }} · {{ $row->exam_date }}</p>
@include('register.roster',['teaching'=>true])
@endsection
