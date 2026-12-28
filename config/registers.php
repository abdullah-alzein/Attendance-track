<?php

use App\Models\Course;
use App\Models\Department;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\Lecture;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;

// Student name: __________ | University ID: __________

$studyYears = 'in:1,2,3,4,5';

return [
    'users' => [
        'module' => 'users', 'model' => User::class, 'label' => 'full_name',
        'filters' => ['role_id', 'status', 'department_id'],
        'fields' => [
            'full_name' => 'string|min:3|max:100',
            'username' => 'regex:/^[A-Za-z0-9_.-]+$/|max:80|unique',
            'email' => 'email|max:255|unique',
            'password' => 'password',
            'phone' => 'digits:10',
            'birth_date' => 'adult',
            'role_id' => '@roles',
            'department_id' => '@departments',
            'photo' => 'image5',
        ],
    ],
    'courses' => [
        'module' => 'courses', 'model' => Course::class, 'label' => 'course_name',
        'filters' => ['department_id', 'semester_id', 'instructor_id', 'academic_year', 'status'],
        'fields' => [
            'course_name' => 'string|min:3|max:100|unique',
            'course_code' => 'regex:/^[A-Z]{2,}[0-9]{3}$/D|max:30|unique',
            'credit_hours' => 'integer|between:1,6',
            'department_id' => '@departments',
            'instructor_id' => '@users',
            'semester_id' => '@semesters',
            'academic_year' => $studyYears,
            'description' => '?string|max:499',
            'prerequisite_id' => '?@courses',
        ],
    ],
    'students' => [
        'module' => 'students', 'model' => Student::class, 'label' => 'full_name',
        'filters' => ['department_id', 'academic_year', 'status'],
        'fields' => [
            'full_name' => 'string|min:3|max:100',
            'university_id' => 'alpha_dash|max:40|unique',
            'national_id' => 'digits:11|unique',
            'birth_date' => 'student_age',
            'phone' => 'digits:10',
            'email' => '?email|max:255|unique',
            'department_id' => '@departments',
            'academic_year' => $studyYears,
            'photo' => 'image2',
            'user_id' => '?@users',
        ],
    ],
    'lectures' => [
        'module' => 'lectures', 'model' => Lecture::class, 'label' => 'title',
        'filters' => ['section_id', 'lecture_date', 'course_id', 'instructor_id'],
        'fields' => [
            'title' => 'string|min:3|max:200',
            'lecture_date' => 'date|before_or_equal:today',
            'lecture_time' => 'date_format:H:i',
            'duration' => 'integer|min:1|max:1440',
            'section_id' => '@sections',
            'course_id' => '@courses',
            'instructor_id' => '@users',
        ],
    ],
    'exams' => [
        'module' => 'exams', 'model' => Exam::class, 'label' => 'room',
        'filters' => ['exam_type_id', 'section_id', 'exam_date', 'course_id'],
        'fields' => [
            'exam_type_id' => '@exam_types',
            'exam_date' => 'date',
            'exam_time' => 'date_format:H:i',
            'duration' => 'integer|min:1',
            'max_grade' => 'numeric|decimal:0,2|between:10,100',
            'min_grade' => 'numeric|decimal:0,2|gt:0|lt:max_grade',
            'section_id' => '@sections',
            'course_id' => '@courses',
            'room' => 'string|max:50',
            'lecture_id' => '?@lectures',
        ],
    ],
    'sections' => [
        'module' => 'students', 'model' => Section::class, 'label' => 'section_name',
        'filters' => ['course_id', 'semester_id'],
        'fields' => [
            'section_name' => 'string|max:100',
            'course_id' => '@courses',
            'instructor_id' => '@users',
            'semester_id' => '@semesters',
            'capacity' => 'integer|min:1|max:10000',
        ],
    ],
    'departments' => [
        'module' => 'courses', 'model' => Department::class, 'label' => 'department_name',
        'filters' => [],
        'fields' => [
            'department_name' => 'string|max:100|unique',
        ],
    ],
    'semesters' => [
        'module' => 'courses', 'model' => Semester::class, 'label' => 'semester_name',
        'filters' => [],
        'fields' => [
            'semester_name' => 'string|max:100',
            'start_date' => 'date',
            'end_date' => 'date|after:start_date',
        ],
    ],
    'roles' => [
        'module' => 'users', 'model' => Role::class, 'label' => 'role_name',
        'filters' => [],
        'fields' => [
            'role_name' => 'string|max:80|unique',
            'level' => 'in:manager,clerk,student',
            'description' => '?string|max:255',
        ],
    ],
    'permissions' => [
        'module' => 'users', 'model' => Permission::class, 'label' => 'permission_name',
        'filters' => ['role_id'],
        'fields' => [
            'permission_name' => 'string|max:100|unique',
            'role_id' => '@roles',
            'ability' => 'in:view,write,manage',
        ],
    ],
    'exam_types' => [
        'module' => 'exams', 'model' => ExamType::class, 'label' => 'type_name',
        'filters' => [],
        'fields' => [
            'type_name' => 'string|max:50|unique',
        ],
    ],
];
