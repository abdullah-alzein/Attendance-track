{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title',$row->{$book->definition['label']})
@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-4"><h1>@yield('title')</h1><div>
@if($book->allowed('write') && $book->editable($row))<a class="btn btn-primary" href="{{ route('records.edit',[$book->name,$row->id]) }}">Edit</a>@endif
<a class="btn btn-light" href="{{ route('records.index',$book->name) }}">Back to list</a></div></div>
<div class="panel"><dl class="row mb-0">
@foreach($book->fields() as $field=>$spec)
@continue($field==='password')
<dt class="col-sm-4">{{ str($field)->replace('_id','')->replace('_',' ')->title() }}</dt>
<dd class="col-sm-8">
@if(str_contains($spec,'@')){{ $row->{(string)str($field)->beforeLast('_id')->camel()}?->{config('registers.'.ltrim($spec,'?@').'.label')} ?? '—' }}
@elseif($field==='photo' && $row->photo)<img class="profile-photo" src="{{ asset('storage/'.$row->photo) }}" alt="Profile photo">
@else{{ $row->$field ?? '—' }}@endif</dd>
@endforeach
@if($row->status)<dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $row->status }}</dd>@endif
</dl></div>
@if($book->name==='students')
<div class="panel"><h2>Section enrollment</h2>@foreach($row->sections as $section)<p>{{ $section->section_name }} · {{ $section->pivot->registration_date }}</p>@endforeach
@if($book->allowed('write'))<form class="row g-2 align-items-end" method="post" action="{{ route('academic.enroll',['students',$row->id]) }}">@csrf
<label class="col-md-5">Section<select name="section_id" class="form-select" required><option value="">Select…</option>@foreach(\App\Models\Section::orderBy('section_name')->get() as $section)<option value="{{ $section->id }}">{{ $section->section_name }}</option>@endforeach</select></label>
<label class="col-md-4">Registration date<input type="date" class="form-control" name="registration_date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required></label><div class="col-auto"><button class="btn btn-outline-primary">Enroll</button></div></form>@endif</div>
@include('register.history',['student'=>$row,'releasedOnly'=>false])
@endif
@if($book->name==='courses' || $book->name==='users')
<div class="panel"><h2>Linked activity</h2>
@foreach($row->sections as $section)<p>Section · {{ $section->section_name }}</p>@endforeach
@foreach($row->lectures as $lecture)<p>Lecture · {{ $lecture->title }} · {{ $lecture->lecture_date }}</p>@endforeach
@if($book->name==='users')<p>{{ $row->attendance()->count() }} attendance entries and {{ $row->grades()->count() }} grades recorded.</p>@endif
</div>@endif
@if(in_array($book->name,['exams','lectures']))@include('register.roster')@endif
@if($book->allowed('manage') && $book->editable($row) && !($book->name==='users' && ($row->id===auth()->id() || $row->role->level==='admin')))
<div class="panel d-flex gap-3 flex-wrap align-items-end">
@if(in_array($book->name,['users','students','courses']))
<form method="post" class="d-flex gap-2 align-items-end" action="{{ route('records.status',[$book->name,$row->id]) }}">@csrf @method('PATCH')
<label>Status<select class="form-select" name="status">@foreach($book->options('status','') as $status)<option @selected($status===$row->status)>{{ $status }}</option>@endforeach</select></label><button class="btn btn-outline-primary">Change status</button></form>@endif
<form data-confirm="Delete this record?" method="post" action="{{ route('records.destroy',[$book->name,$row->id]) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger">Delete record</button></form></div>@endif
@endsection
