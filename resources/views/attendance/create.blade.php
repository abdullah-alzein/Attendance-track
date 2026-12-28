@extends('layouts.app')

@section('title', 'Record Attendance | AttendanceTrack')
@section('page-title', 'Record Attendance')

@section('content')
<section class="panel">
    <h1>Record New Attendance</h1>

    <form action="{{ route('attendance.store') }}" method="POST">
        @csrf

        @include('attendance.fields', ['attendance' => null])

        <button type="submit" class="btn btn-success">Save</button>
        <a href="{{ route('attendance.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</section>
@endsection
