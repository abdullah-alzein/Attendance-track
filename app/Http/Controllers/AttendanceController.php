<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\Attendance;
use App\Models\Lecture;

class AttendanceController extends Controller
{
    public function index()
    {
        $lectures = Lecture::with('attendances')->get();
        $attendances = Attendance::with('lecture')->get();
        
        return view('index', compact('lectures', 'attendances'));
    }

    public function create()
    {
        $lectures = Lecture::all();
        return view('attendance.create', compact('lectures'));
    }

    public function store(AttendanceRequest $request)
    {
        Attendance::create($request->validated());

        return redirect()->route('attendance.index')->with('success', 'Attendance recorded successfully.');
    }

    public function show($id)
    {
        $attendance = Attendance::with('lecture')->findOrFail($id);
        return view('attendance.show', compact('attendance'));
    }

    public function edit($id)
    {
        $attendance = Attendance::findOrFail($id);
        $lectures = Lecture::all();
        return view('attendance.edit', compact('attendance', 'lectures'));
    }

    public function update(AttendanceRequest $request, $id)
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->update($request->validated());

        return redirect()->route('attendance.index')->with('success', 'Attendance updated successfully.');
    }

    public function destroy($id)
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->delete();

        return redirect()->route('attendance.index')->with('success', 'Attendance deleted successfully.');
    }
}
