{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title','Absence report')
@section('content')<h1>Absence report</h1><p>Attendance includes present, late and excused entries. A warning appears when absences exceed {{ $absenceLimit }}% of recorded entries.</p><div class="panel table-responsive"><table class="table"><thead><tr><th>Student</th><th>Subject</th><th>Section</th><th>Absent</th><th>Recorded</th><th>Attendance</th><th>Absence</th><th>Warning</th></tr></thead><tbody>
@forelse($attendanceRates as $rate)
<tr><td>{{ $rate->full_name }} · {{ $rate->university_id }}</td><td>{{ $rate->course_name }} ({{ $rate->course_code }})</td><td>{{ $rate->section_name }}</td><td>{{ $rate->absent_count }}</td><td>{{ $rate->recorded_count }}</td><td>{{ number_format($rate->attendance_rate,1) }}%</td><td>{{ number_format($rate->absence_rate,1) }}%</td><td>@if($rate->show_warning)<strong>Warning:</strong> If this rate stays at this level or increases, the student may fail this subject.@else—@endif</td></tr>
@empty<tr><td colspan="8">No attendance has been recorded.</td></tr>@endforelse
</tbody></table></div>@endsection
