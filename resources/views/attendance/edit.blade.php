@extends('layouts.app')

@section('title', 'Edit Attendance | AttendanceTrack')
@section('page-title', 'Edit Attendance')

@section('content')
<section class="panel">
    <h1>Edit Attendance Record</h1>

    <form action="{{ route('attendance.update', $attendance->id) }}" method="POST">
        @csrf
        @method('PUT')

        @include('attendance.fields')

        <button type="submit" class="btn btn-primary">Update</button>
        <a href="{{ route('attendance.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</section>
@endsection
