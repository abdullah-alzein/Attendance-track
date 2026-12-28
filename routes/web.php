<?php

// Student name: __________ | University ID: __________
use App\Http\Controllers\AcademicController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\RegisterController;
use App\Http\Middleware\EnsureUserSession;
use App\Http\Middleware\ModuleAccess;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.submit');
});
Route::middleware(['auth', EnsureUserSession::class])->group(function () {
    Route::get('/dashboard', [AcademicController::class, 'dashboard'])->name('dashboard');
    Route::get('/student-portal', [AcademicController::class, 'portal'])->name('student.portal');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::put('/exams/{id}/grades/{student}', [AcademicController::class, 'recordGrade'])
        ->whereNumber('id')
        ->whereNumber('student')
        ->defaults('register', 'exams')
        ->middleware(ModuleAccess::class)
        ->name('academic.grade');
    Route::prefix('{register}')->whereIn('register', array_keys(config('registers')))->middleware(ModuleAccess::class)->group(function () {
        Route::get('/', [RegisterController::class, 'index'])->name('records.index');
        Route::get('/create', [RegisterController::class, 'form'])->name('records.create');
        Route::post('/', [RegisterController::class, 'save'])->name('records.store');
        Route::get('/teaching/exams/{id}', [AcademicController::class, 'instructorGrades'])->name('teaching.grades');
        Route::put('/teaching/exams/{id}/{student}', [AcademicController::class, 'instructorMark'])->name('teaching.mark');
        Route::get('/absence-report', [AcademicController::class, 'report'])->name('academic.report');
        Route::get('/grade-sheets/{student}', [AcademicController::class, 'sheet'])->name('academic.sheet');
        Route::get('/{id}', [RegisterController::class, 'show'])->whereNumber('id')->name('records.show');
        Route::get('/{id}/edit', [RegisterController::class, 'form'])->whereNumber('id')->name('records.edit');
        Route::put('/{id}', [RegisterController::class, 'save'])->whereNumber('id')->name('records.update');
        Route::delete('/{id}', [RegisterController::class, 'destroy'])->whereNumber('id')->name('records.destroy');
        Route::patch('/{id}/status', [RegisterController::class, 'status'])->name('records.status');
        Route::post('/{id}/enroll', [AcademicController::class, 'enroll'])->name('academic.enroll');
        Route::put('/{id}/roster/{student}', [AcademicController::class, 'mark'])->name('academic.mark');
        Route::post('/{id}/release', [AcademicController::class, 'release'])->name('academic.release');
    });
});
