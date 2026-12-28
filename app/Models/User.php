<?php

// Student name: __________ | University ID: __________

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = ['id'];

    use HasFactory;

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed'];

    public function allows(string $module, string $ability = 'view'): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->role->level === 'admin') {
            return true;
        }

        return $this->role->level !== 'student' && $this->department->module === $module
            && ($ability !== 'manage' || $this->role->level === 'manager')
            && $this->role->permissions->contains('ability', $ability);
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function students()
    {
        return $this->hasMany(Student::class, 'user_id');
    }

    public function sections()
    {
        return $this->hasMany(Section::class, 'instructor_id');
    }

    public function lectures()
    {
        return $this->hasMany(Lecture::class, 'instructor_id');
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class, 'recorded_by');
    }

    public function grades()
    {
        return $this->hasMany(Grade::class, 'recorded_by');
    }
}
