{{-- Student name: __________ | University ID: __________ --}}
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · AttendanceTrack</title>@vite(['resources/js/app.js'])</head>
<body><header class="campus-header"><div class="container d-flex align-items-center justify-content-between gap-3">
<a class="brand" href="{{ route('dashboard') }}">AttendanceTrack</a>
<form method="post" action="{{ route('logout') }}">@csrf <span class="me-3 d-none d-sm-inline">{{ auth()->user()->full_name }}</span><button class="btn btn-sm btn-outline-light">Sign out</button></form></div></header>
<main class="container py-4">
<nav class="campus-nav" aria-label="University registers">
@foreach(config('registers') as $key=>$definition)
@php($restricted = in_array($key,['roles','permissions','departments','semesters','exam_types']))
@if(auth()->user()->allows($definition['module'],$restricted ? 'manage' : 'view'))
<a @class(['current'=>request()->route('register')===$key]) href="{{ route('records.index',$key) }}">{{ str($key)->replace('_',' ')->title() }}</a>
@endif
@endforeach
</nav>
@if(session('success'))<p role="status" class="alert alert-success">{{ session('success') }}</p>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')</main></body></html>
