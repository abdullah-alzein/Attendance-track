@extends('layouts.app')

@section('title', 'Dashboard | AttendanceTrack')
@section('page-title', 'Dashboard')

@push('styles')
<style>
    .welcome { padding: 6px 0 26px; }
    .eyebrow { margin-bottom: 10px; color: #6277cb; font-size: 12px; font-weight: 700; }
    .welcome h1 { margin: 0; color: #202b3c; font-size: clamp(24px, 3vw, 32px); letter-spacing: -.7px; }
    .welcome p { margin: 11px 0 0; color: #7d8798; font-size: 14px; line-height: 1.8; }
    .hero {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 28px;
        min-height: 220px;
        padding: 34px 38px;
        border-radius: 18px;
        color: #fff;
        background: linear-gradient(115deg, #344ec2 0%, #5575ed 100%);
        box-shadow: 0 14px 30px #415fc522;
    }
    .hero::before, .hero::after {
        position: absolute;
        content: "";
        border: 1px solid #ffffff24;
        border-radius: 50%;
        pointer-events: none;
    }
    .hero::before { width: 270px; height: 270px; left: 18%; top: -150px; }
    .hero::after { width: 330px; height: 330px; left: 7%; bottom: -240px; }
    .hero-copy { position: relative; z-index: 1; max-width: 540px; }
    .hero-kicker { color: #dce4ff; font-size: 12px; }
    .hero h2 { margin: 12px 0 9px; font-size: clamp(21px, 2.4vw, 27px); }
    .hero p { margin: 0; color: #e0e6ff; font-size: 13px; line-height: 1.9; }
    .hero-action {
        position: relative;
        z-index: 1;
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        gap: 9px;
        padding: 12px 17px;
        border-radius: 9px;
        color: #344ec2;
        background: #fff;
        font-size: 12px;
        font-weight: 700;
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .hero-action:hover { transform: translateY(-2px); box-shadow: 0 8px 18px #172a7540; }
    .section-heading { display: flex; align-items: end; justify-content: space-between; gap: 16px; margin: 32px 0 16px; }
    .section-heading h2 { margin: 0; font-size: 17px; }
    .section-heading p { margin: 6px 0 0; color: #929bab; font-size: 12px; }
    .cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
    .card {
        display: flex;
        min-height: 178px;
        flex-direction: column;
        align-items: flex-start;
        padding: 21px;
        border: 1px solid #e9edf2;
        border-radius: 14px;
        background: #fff;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .card:hover { transform: translateY(-3px); border-color: #d6ddff; box-shadow: 0 12px 24px #26334b0c; }
    .card-icon {
        display: grid;
        width: 40px;
        height: 40px;
        place-items: center;
        margin-bottom: 16px;
        border-radius: 12px;
        color: #4969e8;
        background: #eef1ff;
    }
    .card:nth-child(2) .card-icon { color: #2b9c77; background: #e8f7f1; }
    .card:nth-child(3) .card-icon { color: #db8b39; background: #fff4e8; }
    .card-title { font-size: 14px; font-weight: 700; }
    .card-description { margin-top: 8px; color: #8892a2; font-size: 12px; line-height: 1.8; }
    .card-arrow { margin-top: auto; padding-top: 12px; color: #4969e8; font-size: 11px; font-weight: 700; }
    .bottom-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 16px; margin-top: 20px; }
    .info-panel { min-height: 150px; padding: 21px; border: 1px solid #e9edf2; border-radius: 14px; background: #fff; }
    .info-panel h3 { margin: 0; font-size: 14px; }
    .info-panel p { margin: 10px 0 0; color: #8892a2; font-size: 12px; line-height: 1.9; }
    .steps { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 16px; }
    .step { padding: 8px 11px; border-radius: 8px; color: #58667a; background: #f5f7fa; font-size: 11px; }
    .step b { margin-right: 5px; color: #4969e8; }
    .footer { margin-top: 25px; color: #a0a8b5; font-size: 10px; text-align: center; }
    @media (max-width: 900px) {
        .cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .card:last-child { grid-column: span 2; min-height: 145px; }
    }
    @media (max-width: 640px) {
        .welcome { padding: 3px 0 20px; }
        .welcome p { font-size: 12px; }
        .hero { min-height: 0; align-items: flex-start; flex-direction: column; padding: 25px 22px; }
        .hero-action { padding: 11px 14px; }
        .cards, .bottom-grid { grid-template-columns: 1fr; }
        .card:last-child { grid-column: auto; min-height: 160px; }
        .section-heading { align-items: flex-start; flex-direction: column; }
    }
</style>
@endpush

@section('content')
<section class="welcome">
    <div class="eyebrow">DASHBOARD</div>
    <h1>Track student Attendance</h1>
    <p>Everything you need to organize lectures and track student attendance in one place.</p>
</section>

<section class="hero" aria-labelledby="hero-title">
    <div class="hero-copy">
        <div class="hero-kicker">Simpler management, clearer insights</div>
        <h2 id="hero-title">A better way to manage attendance</h2>
        <p>Record attendance, review records, and keep track of lectures from one convenient dashboard.</p>
    </div>
    <a class="hero-action" href="{{ route('attendance.create') }}">Record attendance <span aria-hidden="true">→</span></a>
</section>

<section aria-labelledby="services-title">
    <div class="section-heading">
        <div><h2 id="services-title">Manage your system</h2><p>Choose where you would like to start</p></div>
    </div>
    <div class="cards">
        <a class="card" href="{{ route('attendance.index') }}">
            <span class="card-icon" aria-hidden="true"><svg width="21" height="21" viewBox="0 0 24 24" fill="none"><path d="M5 4h14a2 2 0 0 1 2 2v13H3V6a2 2 0 0 1 2-2Zm2 4h10M7 12h3m3 0h4m-10 4h3m3 0h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            <span class="card-title">Attendance records</span>
            <span class="card-description">Review attendance, absences, and late arrivals.</span>
            <span class="card-arrow">View records →</span>
        </a>
        <a class="card" href="{{ route('attendance.create') }}">
            <span class="card-icon" aria-hidden="true"><svg width="21" height="21" viewBox="0 0 24 24" fill="none"><path d="M12 5v14m-7-7h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
            <span class="card-title">Record attendance</span>
            <span class="card-description">Add a new attendance record for the right lecture.</span>
            <span class="card-arrow">Add a record →</span>
        </a>
        <div class="card">
            <span class="card-icon" aria-hidden="true"><svg width="21" height="21" viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h17M8 15l3-4 3 2 5-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            <span class="card-title">Track attendance</span>
            <span class="card-description">Keep attendance details organized and student records close at hand.</span>
            <span class="card-arrow">Attendance overview</span>
        </div>
    </div>
</section>

<div class="bottom-grid">
    <section class="info-panel">
        <h3>Get started in three steps</h3>
        <p>Use the main tools to manage lecture attendance and review records.</p>
        <div class="steps">
            <span class="step"><b>1</b> Select a lecture</span>
            <span class="step"><b>2</b> Enter a student ID</span>
            <span class="step"><b>3</b> Set attendance status</span>
        </div>
    </section>
    <section class="info-panel">
        <h3>Clear and simple management</h3>
        <p>Attendance records include each student's details, with options to edit or delete records when needed.</p>
    </section>
</div>
<footer class="footer">AttendanceTrack · Attendance Management System</footer>
@endsection
