<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'credit_hours',
        'code',
        'description',
        'title',
    ];

    protected $casts = [
        'credit_hours' => 'integer',
    ];

    // Many-to-Many: Course has many Students through StudentCourse
    public function students()
    {
        return $this->belongsToMany(Student::class, 'student_courses')
            ->using(StudentCourse::class)
            ->withPivot(['attendance', 'status', 'grade', 'registered_at'])
            ->withTimestamps();
    }

    // Many-to-Many: Course has many FacultyMembers through TeacherCourse
    public function teachers()
    {
        return $this->belongsToMany(FacultyMember::class, 'teacher_courses', 'course_id', 'teacher_id')
            ->using(TeacherCourse::class)
            ->withPivot(['schedule', 'capacity', 'session_type'])
            ->withTimestamps();
    }

    // One-to-Many: Course has many CourseMaterials
    public function materials()
    {
        return $this->hasMany(CourseMaterial::class);
    }

    // One-to-Many: Course has many StudentCourses
    public function studentCourses()
    {
        return $this->hasMany(StudentCourse::class);
    }

    // One-to-Many: Course has many TeacherCourses
    public function teacherCourses()
    {
        return $this->hasMany(TeacherCourse::class);
    }

    // Many-to-Many: Course has many prerequisite Courses
    public function prerequisites()
    {
        return $this->belongsToMany(
            Course::class,
            'course_prerequisites',
            'course_id',
            'prerequisite_course_id'
        )->withTimestamps();
    }

    // Many-to-Many: Course is a prerequisite for many Courses
    public function requiredFor()
    {
        return $this->belongsToMany(
            Course::class,
            'course_prerequisites',
            'prerequisite_course_id',
            'course_id'
        )->withTimestamps();
    }
}
