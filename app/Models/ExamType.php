<?php

// Student name: __________ | University ID: __________

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamType extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'exam_types';

    protected $guarded = ['id'];

    public function exams()
    {
        return $this->hasMany(Exam::class, 'exam_type_id');
    }
}
