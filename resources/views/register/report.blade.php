{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title','Absence report')
@section('content')<h1>Absence report</h1><p>Absences as a percentage of recorded lectures for each student. Rates above 25% are flagged.</p><div class="panel table-responsive"><table class="table"><thead><tr><th>Student</th><th>Absent</th><th>Recorded</th><th>Rate</th><th>Warning</th></tr></thead><tbody>
@foreach($students as $student)@php($rate=$student->attendance_count ? 100*$student->absent_count/$student->attendance_count : null)
<tr><td>{{ $student->full_name }} · {{ $student->university_id }}</td><td>{{ $student->absent_count }}</td><td>{{ $student->attendance_count }}</td><td>{{ $rate===null?'—':round($rate,1).'%' }}</td><td>{{ $rate>25?'Above limit':'—' }}</td></tr>@endforeach
</tbody></table></div>@endsection
