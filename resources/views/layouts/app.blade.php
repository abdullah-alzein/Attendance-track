<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f7f9">
    <title>@yield('title', 'Attendance Track')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            color: #202b3c;
            background: #f6f7f9;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
        }

        * { box-sizing: border-box; }
        body { margin: 0; min-width: 320px; background: #f6f7f9; }
        a { color: inherit; text-decoration: none; }
        button, a { -webkit-tap-highlight-color: transparent; }
        .shell { display: flex; min-height: 100vh; }
        .sidebar {
            position: sticky;
            top: 0;
            width: 252px;
            height: 100vh;
            flex: 0 0 252px;
            padding: 28px 18px;
            overflow-y: auto;
            background: #fff;
            border-right: 1px solid #e8ebf0;
        }
        .brand { display: flex; align-items: center; gap: 12px; padding: 0 8px 34px; }
        .brand-mark {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            place-items: center;
            border-radius: 13px;
            color: #fff;
            background: #4969e8;
            box-shadow: 0 7px 16px #4969e833;
        }
        .brand-name { font-size: 15px; font-weight: 700; letter-spacing: -.3px; }
        .brand-caption { margin-top: 4px; color: #929bab; font-size: 11px; }
        .nav-label { padding: 0 12px 10px; color: #9aa3b1; font-size: 11px; }
        .nav-list { display: grid; gap: 5px; }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 44px;
            padding: 0 12px;
            border-radius: 10px;
            color: #667184;
            font-size: 13px;
            transition: background .18s ease, color .18s ease;
        }
        .nav-link:hover, .nav-link.active { color: #3e5fd8; background: #eef1ff; }
        .nav-link.active { font-weight: 700; }
        .nav-icon { display: inline-flex; width: 19px; height: 19px; flex: 0 0 19px; }
        .sidebar-note {
            margin-top: 38px;
            padding: 16px;
            border: 1px solid #e9edf4;
            border-radius: 13px;
            background: #fafbfc;
        }
        .sidebar-note strong { display: block; margin-bottom: 7px; font-size: 12px; }
        .sidebar-note p { margin: 0; color: #828c9d; font-size: 11px; line-height: 1.8; }
        .main { flex: 1; min-width: 0; padding: 0 42px 42px; }
        .topbar {
            position: sticky;
            z-index: 5;
            top: 0;
            display: flex;
            min-height: 78px;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e8ebf0;
            background: #f6f7f9f2;
            backdrop-filter: blur(12px);
        }
        .breadcrumb { color: #8d97a7; font-size: 12px; }
        .profile-actions { display: flex; align-items: center; gap: 22px; }
        .profile { display: flex; align-items: center; gap: 12px; }
        .profile-copy { text-align: left; }
        .profile-name { font-size: 12px; font-weight: 700; }
        .profile-role { margin-top: 4px; color: #929bab; font-size: 10px; }
        .logout-form { margin: 0; }
        .logout-button {
            display: inline-flex;
            min-height: 38px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 13px;
            border: 1px solid #dfe4ec;
            border-radius: 9px;
            color: #465875;
            background: #fff;
            cursor: pointer;
            font: inherit;
            font-size: 12px;
            font-weight: 700;
            transition: border-color .18s ease, color .18s ease, background .18s ease;
        }
        .logout-button:hover { border-color: #cbd5ff; color: #3e5fd8; background: #f7f8ff; }
        .logout-button svg { width: 16px; height: 16px; }
        .avatar {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            place-items: center;
            border-radius: 50%;
            color: #3e5fd8;
            background: #e8edff;
            font-size: 13px;
            font-weight: 700;
        }
        .content { width: min(1120px, 100%); margin: 0 auto; padding-top: 32px; }
        h1, h2 { margin: 0 0 20px; font-size: 24px; }
        .panel { padding: 24px; border: 1px solid #e8ebf0; border-radius: 14px; background: #fff; }
        .table-wrap { overflow-x: auto; }
        .table { width: 100%; border-collapse: collapse; text-align: left; }
        .table th, .table td { padding: 13px 12px; border-bottom: 1px solid #edf0f4; font-size: 13px; }
        .table th { color: #697589; font-size: 11px; text-transform: uppercase; }
        .btn { display: inline-flex; min-height: 36px; align-items: center; justify-content: center; padding: 0 12px; border: 0; border-radius: 7px; color: #fff; background: #4969e8; cursor: pointer; font: inherit; font-size: 12px; }
        .btn-secondary { color: #566174; background: #edf0f5; }
        .btn-danger { background: #d84e4e; }
        .btn + .btn, .btn + form { margin-left: 5px; }
        .form-group { margin-bottom: 17px; }
        .form-label { display: block; margin-bottom: 7px; font-size: 12px; font-weight: 700; }
        .form-control { width: 100%; min-height: 42px; padding: 9px 11px; border: 1px solid #dfe4ec; border-radius: 8px; color: #202b3c; background: #fff; font: inherit; font-size: 13px; }
        .form-control[aria-invalid="true"] { border-color: #a93636; }
        .field-error { margin: 6px 0 0; color: #a93636; font-size: 13px; }
        .alert { margin-bottom: 18px; padding: 12px 14px; border-radius: 8px; font-size: 13px; }
        .alert-success { color: #236a4b; background: #e8f7f1; }
        .alert-danger { color: #a93636; background: #fff0f0; }
        @media (max-width: 900px) {
            .sidebar { width: 215px; flex-basis: 215px; }
            .main { padding-right: 25px; padding-left: 25px; }
        }
        @media (max-width: 640px) {
            .shell { display: block; }
            .sidebar {
                position: sticky;
                z-index: 6;
                top: 0;
                width: 100%;
                height: auto;
                padding: 12px 16px 10px;
                overflow: visible;
                border-right: 0;
                border-bottom: 1px solid #e8ebf0;
            }
            .brand { padding: 0 2px 12px; }
            .nav-label, .sidebar-note { display: none; }
            .nav-list { display: flex; overflow-x: auto; gap: 7px; padding-bottom: 1px; }
            .nav-link { min-height: 38px; flex: 0 0 auto; gap: 7px; padding: 0 10px; font-size: 11px; }
            .nav-icon { width: 16px; height: 16px; flex-basis: 16px; }
            .main { padding: 0 17px 28px; }
            .topbar { top: 108px; min-height: 60px; }
            .profile-actions { gap: 9px; }
            .profile { gap: 7px; }
            .profile-role { display: none; }
            .avatar { width: 34px; height: 34px; flex-basis: 34px; }
            .logout-button { min-height: 35px; gap: 6px; padding: 0 9px; font-size: 11px; }
            .content { padding-top: 23px; }
            .panel { padding: 17px; }
        }
        @media (max-width: 380px) {
            .profile-actions { gap: 7px; }
            .profile { gap: 5px; }
            .profile-name { max-width: 74px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .logout-button { gap: 4px; padding: 0 7px; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="shell">
        <aside class="sidebar" aria-label="Main navigation">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="AttendanceTrack home">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="23" height="23" viewBox="0 0 24 24" fill="none">
                        <path d="M7 3v3m10-3v3M4 9h16M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        <path d="m8 14 2.2 2.2L16 11" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span><span class="brand-name">Attendance Track</span></span>
            </a>

            <div class="nav-label">MAIN MENU</div>
            <nav class="nav-list">
                <a class="nav-link{{ request()->routeIs('dashboard') ? ' active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                    <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 4h6v7H4zM14 4h6v4h-6zM14 12h6v8h-6zM4 15h6v5H4z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg></span>
                    Dashboard
                </a>
                <a class="nav-link{{ request()->routeIs('attendance.index', 'attendance.show', 'attendance.edit') ? ' active' : '' }}" href="{{ route('attendance.index') }}" @if(request()->routeIs('attendance.index', 'attendance.show', 'attendance.edit')) aria-current="page" @endif>
                    <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 4h14a2 2 0 0 1 2 2v13H3V6a2 2 0 0 1 2-2Zm2 4h10M7 12h3m3 0h4m-10 4h3m3 0h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    Attendance Records
                </a>
                <a class="nav-link{{ request()->routeIs('attendance.create') ? ' active' : '' }}" href="{{ route('attendance.create') }}" @if(request()->routeIs('attendance.create')) aria-current="page" @endif>
                    <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 5v14m-7-7h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                    Record Attendance
                </a>
            </nav>

            <div class="sidebar-note">
                <strong>Your workspace is ready</strong>
                <p>Organize lectures and record student attendance, all in one place.</p>
            </div>
        </aside>

        <main class="main">
            <header class="topbar">
                <div class="breadcrumb">Home <span aria-hidden="true">/</span> @yield('page-title', 'Dashboard')</div>
                <div class="profile-actions">
                    <form class="logout-form" action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="logout-button" type="submit">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Sign out
                        </button>
                    </form>
                    <div class="profile">
                        <div class="profile-copy">
                            <div class="profile-name">{{ auth()->user()->name }}</div>
                            <div class="profile-role">Account #{{ session('user_id') }}</div>
                        </div>
                        <div class="avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    </div>
                </div>
            </header>

            <div class="content">
                @if (session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
