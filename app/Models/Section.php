<?php

// Student name: __________ | University ID: __________

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $table = 'sections';

    protected $guarded = ['id'];

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'section_id');
    }

    public function lectures()
    {
        return $this->hasMany(Lecture::class, 'section_id');
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'section_id');
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'student_section')->withPivot('registration_date')->withTimestamps();
    }
}
