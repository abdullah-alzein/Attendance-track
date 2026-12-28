<?php

// Student name: __________ | University ID: __________

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceStatus extends Model
{
    protected $table = 'attendance_status';

    protected $guarded = ['id'];

    public function attendance()
    {
        return $this->hasMany(Attendance::class, 'status', 'status_name');
    }
}
