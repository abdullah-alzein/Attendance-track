@extends('layouts.app')

@section('title', 'Attendance Records | AttendanceTrack')
@section('page-title', 'Attendance Records')

@section('content')
<section class="panel">
    <h1>Attendance Records</h1>
    <p style="margin:0 0 20px"><a class="btn" href="{{ route('attendance.create') }}">Record New Attendance</a></p>

    @if($attendances->isEmpty())
        <p>No attendance records have been added yet.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Lecture</th>
                        <th>Student ID</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($attendances as $attendance)
                    <tr>
                        <td>{{ $attendance->id }}</td>
                        <td>{{ $attendance->lecture->title ?? 'Not available' }}</td>
                        <td>{{ $attendance->student_id }}</td>
                        <td>{{ ucfirst($attendance->status) }}</td>
                        <td>
                            <a class="btn btn-secondary" href="{{ route('attendance.show', $attendance->id) }}">View</a>
                            <a class="btn" href="{{ route('attendance.edit', $attendance->id) }}">Edit</a>
                            <form action="{{ route('attendance.destroy', $attendance->id) }}" method="POST" style="display:inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this record?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
