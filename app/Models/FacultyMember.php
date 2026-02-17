<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FacultyMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department',
        'employment_type',
    ];

    // One-to-One: FacultyMember belongs to User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Many-to-Many: FacultyMember has many Courses through TeacherCourse
    public function courses()
    {
        return $this->belongsToMany(Course::class, 'teacher_courses', 'teacher_id', 'course_id')
            ->withPivot(['semester_id', 'schedule', 'capacity', 'session_type', 'section'])
            ->withTimestamps();
    }

    // One-to-Many: FacultyMember has many TeacherCourses
    public function teacherCourses()
    {
        return $this->hasMany(TeacherCourse::class, 'teacher_id');
    }
}
