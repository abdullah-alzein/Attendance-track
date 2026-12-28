@extends('layouts.app')

@section('title', 'Attendance Record | AttendanceTrack')
@section('page-title', 'Attendance Record')

@section('content')
<section class="panel">
    <h1>Attendance Record</h1>
    <div class="table-wrap">
        <table class="table">
            <tbody>
                <tr>
                    <th scope="row">Lecture</th>
                    <td>{{ $attendance->lecture->title ?? 'Not available' }}</td>
                </tr>
                <tr>
                    <th scope="row">Student ID</th>
                    <td>{{ $attendance->student_id }}</td>
                </tr>
                <tr>
                    <th scope="row">Status</th>
                    <td>{{ ucfirst($attendance->status) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <p style="margin:18px 0 0">
        <a class="btn" href="{{ route('attendance.edit', $attendance->id) }}">Edit record</a>
        <a class="btn btn-secondary" href="{{ route('attendance.index') }}">Back to records</a>
    </p>
</section>
@endsection
