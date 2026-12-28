<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'lecture_id' => ['bail', 'required', 'integer', 'exists:lectures,id'],
            'student_id' => ['bail', 'required', 'integer', 'min:1'],
            'status' => ['required', 'in:present,absent,late'],
        ];
    }

    public function attributes(): array
    {
        return [
            'lecture_id' => 'lecture',
            'student_id' => 'student ID',
            'status' => 'attendance status',
        ];
    }
}
