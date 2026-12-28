<?php

// Student name: __________ | University ID: __________

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    protected $table = 'semesters';

    protected $guarded = ['id'];

    public function courses()
    {
        return $this->hasMany(Course::class, 'semester_id');
    }

    public function sections()
    {
        return $this->hasMany(Section::class, 'semester_id');
    }
}
