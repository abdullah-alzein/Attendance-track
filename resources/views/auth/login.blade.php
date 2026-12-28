{{-- Student name: __________ | University ID: __________ --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102d70">
    <title>Sign in | AttendanceTrack</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            color: #12285d;
            background: #edf3ff;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
        }

        * { box-sizing: border-box; }
        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
        }
        .login-page {
            display: grid;
            min-height: 100vh;
            grid-template-columns: minmax(340px, 38%) 1fr;
        }
        .welcome-panel {
            position: relative;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            overflow: hidden;
            padding: clamp(32px, 5vw, 64px);
            color: #fff;
            background:
                radial-gradient(ellipse at 82% 86%, #173c88 0, transparent 38%),
                linear-gradient(145deg, #102d70 0%, #092052 100%);
        }
        .welcome-panel::before,
        .welcome-panel::after {
            position: absolute;
            z-index: 0;
            border: 1px solid #ffffff0d;
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }
        .welcome-panel::before {
            right: -170px;
            bottom: -240px;
            width: 520px;
            height: 520px;
            background: #3d6fd30b;
        }
        .welcome-panel::after {
            bottom: -310px;
            left: -150px;
            width: 480px;
            height: 480px;
            background: #5b86eb0a;
        }
        .brand {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 14px;
            color: inherit;
            text-decoration: none;
        }
        .brand-mark { display: flex; width: 54px; height: 54px; flex: 0 0 54px; align-items: center; justify-content: center; }
        .brand-name { font-size: 21px; font-weight: 700; letter-spacing: -.5px; }
        .brand-caption { margin-top: 5px; color: #c1d5ff; font-size: 13px; }
        .welcome-copy {
            position: relative;
            z-index: 1;
            margin-top: clamp(54px, 8vh, 86px);
        }
        .welcome-copy h1 {
            max-width: 410px;
            margin: 0;
            color: #fff;
            font-size: clamp(25px, 3vw, 32px);
            letter-spacing: -.8px;
            line-height: 1.25;
        }
        .welcome-copy h1 span { color: #b7d0ff; }
        .welcome-copy p {
            max-width: 390px;
            margin: 17px 0 0;
            color: #c2d2f3;
            font-size: 14px;
            line-height: 1.7;
        }
        .study-illustration {
            position: relative;
            z-index: 1;
            display: block;
            width: min(100%, 410px);
            height: auto;
            margin: auto auto 4px;
            filter: drop-shadow(0 18px 22px #04163e4d);
        }
        .form-panel {
            display: grid;
            min-width: 0;
            min-height: 100vh;
            padding: 48px;
            place-items: center;
            overflow: hidden;
            background:
                radial-gradient(ellipse at 100% 20%, #dce8ff 0, transparent 31%),
                radial-gradient(ellipse at 0% 100%, #e1eaff 0, transparent 32%),
                #f1f5ff;
        }
        .login-card {
            width: min(100%, 550px);
            padding: clamp(30px, 4vw, 46px);
            border: 1px solid #ffffffc9;
            border-radius: 16px;
            background: #ffffffed;
            box-shadow: 0 18px 55px #183d8314;
        }
        .login-card h2 {
            margin: 0;
            color: #10265e;
            font-size: clamp(27px, 3.2vw, 34px);
            letter-spacing: -.8px;
        }
        .intro { margin: 10px 0 27px; color: #7789b0; font-size: 15px; line-height: 1.6; }
        .field { margin-bottom: 18px; }
        .field-label {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            clip-path: inset(50%);
            border: 0;
        }
        .input-wrap { position: relative; }
        .field-icon {
            position: absolute;
            top: 50%;
            left: 17px;
            display: flex;
            width: 21px;
            height: 21px;
            align-items: center;
            color: #7185b0;
            transform: translateY(-50%);
            pointer-events: none;
        }
        .field input {
            width: 100%;
            min-height: 56px;
            padding: 0 48px 0 62px;
            border: 1px solid #d6e0f1;
            border-radius: 11px;
            outline: none;
            color: #172d61;
            background: #fff;
            font: inherit;
            font-size: 14px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .field input::placeholder { color: #8798ba; opacity: 1; }
        .field input:focus { border-color: #4b7df0; box-shadow: 0 0 0 3px #3473f21c; }
        .field input[aria-invalid="true"] { border-color: #a93636; }
        .password-toggle {
            position: absolute;
            top: 50%;
            right: 13px;
            display: grid;
            width: 34px;
            height: 34px;
            padding: 0;
            place-items: center;
            border: 0;
            border-radius: 7px;
            color: #7185b0;
            background: transparent;
            cursor: pointer;
            transform: translateY(-50%);
        }
        .password-toggle:hover { color: #2868ee; background: #f0f5ff; }
        .password-toggle:focus-visible { outline: 2px solid #3473f2; outline-offset: 2px; }
        .form-options { display: flex; align-items: center; margin: 1px 0 26px; }
        .remember {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #273b6b;
            cursor: pointer;
            font-size: 13px;
        }
        .remember input {
            width: 21px;
            height: 21px;
            margin: 0;
            accent-color: #2868ee;
        }
        .field-error { margin: 6px 0 0; color: #a93636; font-size: 13px; line-height: 1.6; }
        .success {
            margin: 0 0 18px;
            padding: 11px 13px;
            border: 1px solid #c3e4d3;
            border-radius: 9px;
            color: #236a4b;
            background: #e8f7f1;
            font-size: 13px;
            line-height: 1.6;
        }
        .submit {
            display: flex;
            width: 100%;
            min-height: 56px;
            align-items: center;
            justify-content: center;
            gap: 13px;
            border: 0;
            border-radius: 11px;
            color: #fff;
            background: linear-gradient(100deg, #2869f5, #2360ec);
            box-shadow: 0 8px 18px #2869f52b;
            cursor: pointer;
            font: inherit;
            font-size: 15px;
            font-weight: 700;
            transition: filter .15s ease, transform .15s ease;
        }
        .submit:hover { filter: brightness(.96); transform: translateY(-1px); }
        .submit:focus-visible { outline: 3px solid #8fb1ff; outline-offset: 3px; }
        .submit svg { width: 21px; height: 21px; }
        .card-footer { margin: 23px 0 0; color: #7d8cae; font-size: 12px; text-align: center; }
        @media (max-width: 900px) {
            .login-page { grid-template-columns: minmax(290px, 40%) 1fr; }
            .welcome-panel { padding: 36px 30px; }
            .form-panel { padding: 30px; }
        }
        @media (max-width: 680px) {
            .login-page { display: block; }
            .welcome-panel { display: none; }
            .form-panel { min-height: 100vh; padding: 24px 18px; }
            .login-card { padding: 32px 25px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>
    <main class="login-page">
        <aside class="welcome-panel" aria-label="About AttendanceTrack">
            <a class="brand" href="/" aria-label="AttendanceTrack home">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="54" height="48" viewBox="0 0 54 48" fill="none">
                        <path d="M3 16.3 25.2 5.5a4 4 0 0 1 3.6 0L51 16.3 28.8 27.1a4 4 0 0 1-3.6 0L3 16.3Z" fill="currentColor"/>
                        <path d="M11 21.3v9.1c0 2.2 7.2 8.1 16 8.1s16-5.9 16-8.1v-9.1L28.8 29a4 4 0 0 1-3.6 0L11 21.3Z" fill="currentColor"/>
                        <path d="M50 17v12" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                        <circle cx="50" cy="32" r="2.5" fill="currentColor"/>
                    </svg>
                </span>
                <span>
                    <span class="brand-name">AttendanceTrack</span>
                    <span class="brand-caption">University Management System</span>
                </span>
            </a>

            <div class="welcome-copy">
                <h1>Track Attendance.<br><span>Manage Your University.</span></h1>
                <p>A modern and simple system to manage students, courses, attendance, exams and more.</p>
            </div>

            <img class="study-illustration" src="{{ asset('images/study-illustration.png') }}" alt="Graduation cap on a stack of books beside a plant">
        </aside>

        <section class="form-panel" aria-label="Sign in">
            <div class="login-card">
                <h2>Welcome Back!</h2>
                <p class="intro">Sign in to your account to continue.</p>

                @if (session('success'))
                    <div class="success" role="status">{{ session('success') }}</div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST">
                    @csrf
                    @php($previousUsername = old('username'))
                    <div class="field">
                        <label class="field-label" for="username">Username</label>
                        <div class="input-wrap">
                            <span class="field-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="21" height="21" fill="none">
                                    <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="2"/>
                                    <path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <input type="text" name="username" id="username" value="{{ is_string($previousUsername) ? $previousUsername : '' }}"
                                placeholder="Username" autocomplete="username" required autofocus
                                @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                        </div>
                        @error('username')
                            <p class="field-error" id="username-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="field">
                        <label class="field-label" for="password">Password</label>
                        <div class="input-wrap">
                            <span class="field-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="21" height="21" fill="none">
                                    <rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="2"/>
                                    <path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                            </span>
                            <input type="password" name="password" id="password" placeholder="Password" autocomplete="current-password" required
                                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle>
                                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" aria-hidden="true">
                                    <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                                    <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="2"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="field-error" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="submit">
                        Login
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 12h15m-6-6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </form>

                <p class="card-footer">University Management System</p>
            </div>
        </section>
    </main>
    <script>
        document.querySelector('[data-password-toggle]')?.addEventListener('click', function () {
            const password = document.getElementById('password');
            const isVisible = password.type === 'text';

            password.type = isVisible ? 'password' : 'text';
            this.setAttribute('aria-pressed', String(!isVisible));
            this.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
        });
    </script>
</body>
</html>
