{{-- Student name: __________ | University ID: __________ --}}
@extends('layouts.university')
@section('title',($row->exists?'Edit ':'Add ').str($book->name)->replace('_',' ')->singular())
@section('content')
<h1 class="mb-4">@yield('title')</h1>
<form class="panel" enctype="multipart/form-data" method="post" action="{{ $row->exists ? route('records.update',[$book->name,$row->id]) : route('records.store',$book->name) }}">
@csrf @if($row->exists) @method('PUT') @endif
<div class="row g-3">@foreach($book->fields() as $field=>$spec)
@php
$optional = str_starts_with($spec,'?') || str_starts_with($spec,'image') || ($field==='password' && $row->exists);
$spec = ltrim($spec,'?');
if ($field==='level' && $row->level==='admin') $spec='in:admin';
$value = old($field,$row->$field);
$type = match(true) {
    $spec==='password'=>'password',str_starts_with($spec,'image')=>'file',str_starts_with($spec,'email')=>'email',
    str_contains($spec,'date_format')=>'time',str_starts_with($spec,'date') || in_array($spec,['adult','student_age'])=>'date',
    str_contains($spec,'integer')=>'number',default=>'text',
};
@endphp
<label class="col-md-6"><span class="form-label">{{ str($field)->replace('_id',' ID')->replace('_',' ')->ucfirst() }}</span>
@if(str_starts_with($spec,'@') || str_starts_with($spec,'in:'))
<select class="form-select" name="{{ $field }}" @required(!$optional)><option value="">Select…</option>
@foreach($book->options($field,$spec) as $id=>$name)<option value="{{ $id }}" @selected($value==$id)>{{ $name }}</option>@endforeach</select>
@else<input class="form-control" name="{{ $field }}" type="{{ $type }}" @required(!$optional)
@if($type==='file') accept="image/jpeg,image/png" @elseif($type==='password') minlength="8" autocomplete="new-password" @else value="{{ $type==='time'?substr((string)$value,0,5):$value }}" @endif
@if(str_starts_with($spec,'digits:')) pattern="{{ '[0-9]{'.substr($spec,7,2).'}' }}" @endif
@if($field==='lecture_date') max="{{ today()->toDateString() }}" @endif
@if(in_array($spec,['adult','student_age'])) max="{{ today()->subYears($spec==='adult'?18:17)->toDateString() }}" @endif
@if(preg_match('/(?:^|\|)min:(\d+)/',$spec,$length) && $type==='text') minlength="{{ $length[1] }}" @endif
@if(preg_match('/(?:^|\|)max:(\d+)/',$spec,$length) && in_array($type,['text','email'])) maxlength="{{ $length[1] }}" @endif
@if($field==='duration') max="1440" @endif
@if($type==='number') min="{{ $field==='min_grade'?0:($field==='max_grade'?10:1) }}" @endif
@if($field==='credit_hours') max="6" @elseif($field==='max_grade') max="100" @endif
>@endif</label>
@if($field==='password')<label class="col-md-6">Confirm password<input type="password" class="form-control" name="password_confirmation" autocomplete="new-password" @required(!$row->exists)></label>@endif
@endforeach</div>
<div class="mt-4"><button class="btn btn-primary">Save</button> <a class="btn btn-light" href="{{ route('records.index',$book->name) }}">Cancel</a></div></form>
@endsection
