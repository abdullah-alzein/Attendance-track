{{-- Student name: __________ | University ID: __________ --}}
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · AttendanceTrack</title>@vite(['resources/js/app.js'])</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main-content">Skip to content</a>
<header class="mobile-bar d-lg-none">
    <a class="brand" href="{{ route('dashboard') }}">AttendanceTrack</a>
    <button class="btn btn-sm btn-outline-light" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">Menu</button>
</header>
<div class="campus-shell">
<aside class="campus-sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Site menu">
    <div class="sidebar-heading">
        <a class="brand" href="{{ route('dashboard') }}">AttendanceTrack</a>
        <button class="btn-close btn-close-white d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close menu"></button>
    </div>
    <nav class="sidebar-links" aria-label="Main navigation">
        <a @if(request()->routeIs('dashboard', 'student.portal')) aria-current="page" @endif href="{{ route('dashboard') }}">Dashboard</a>
        @php
            $isAdmin = auth()->user()->role->level === 'admin';
            $headings = [
                'users' => 'User Management',
                'courses' => 'Course Management',
                'students' => 'Student Management',
                'lectures' => 'Attendance Management',
                'exams' => 'Exam Management',
            ];
            $groups = collect(config('registers'))->filter(function ($definition, $key) {
                $restricted = in_array($key, ['roles', 'permissions', 'departments', 'semesters', 'exam_types']);
                return auth()->user()->allows($definition['module'], $restricted ? 'manage' : 'view');
            })->groupBy('module', true);
        @endphp
        @if(request()->routeIs('student.portal') && isset($student))
            <details class="sidebar-group" open>
                <summary>My studies</summary>
                <a href="#sections">Sections and lectures</a>
                <a href="#attendance">My attendance</a>
                <a href="#grades">Released grades</a>
            </details>
        @endif
        @foreach($groups as $module => $registers)
            <details class="sidebar-group" name="module-navigation" @if(!$isAdmin || $registers->has(request()->route('register'))) open @endif>
                <summary>{{ $headings[$module] }}</summary>
                @foreach($registers->keys() as $key)
                    @php($showCreate = !$isAdmin && auth()->user()->allows($module, 'write'))
                    @php($selected = request()->route('register') === $key)
                    <a @if($selected && !request()->routeIs('academic.report') && !($showCreate && request()->routeIs('records.create'))) aria-current="true" @endif href="{{ route('records.index', $key) }}">{{ str($key)->replace('_', ' ')->title() }}</a>
                    @if($showCreate)
                        <a @if($selected && request()->routeIs('records.create')) aria-current="page" @endif href="{{ route('records.create', $key) }}">Add {{ str($key)->replace('_', ' ')->singular() }}</a>
                    @endif
                @endforeach
                @if($module === 'lectures' && auth()->user()->allows('lectures', 'manage'))
                    <a @if(request()->routeIs('academic.report')) aria-current="page" @endif href="{{ route('academic.report', 'lectures') }}">Absence report</a>
                @endif
            </details>
        @endforeach
    </nav>
    <div class="sidebar-account">
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-light w-100">Sign out</button>
        </form>
        <div class="sidebar-name">{{ auth()->user()->full_name }}</div>
    </div>
</aside>
<main id="main-content" tabindex="-1" class="container-fluid campus-content py-4">
@if(session('success'))<p role="status" class="alert alert-success">{{ session('success') }}</p>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')</main></div></body></html>
