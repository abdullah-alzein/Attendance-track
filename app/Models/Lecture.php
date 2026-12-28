<?php

// Student name: __________ | University ID: __________

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lecture extends Model
{
    protected $table = 'lectures';

    protected $guarded = ['id'];

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class, 'lecture_id');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'lecture_id');
    }
}
