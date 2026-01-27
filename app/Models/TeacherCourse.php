<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class TeacherCourse extends Pivot
{
    use HasFactory;

    protected $table = 'teacher_courses';

    public $incrementing = true;

    protected $fillable = [
        'teacher_id',
        'course_id',
        'schedule',
        'capacity',
        'session_type',
    ];

    protected $casts = [
        'schedule' => 'datetime:H:i',
        'capacity' => 'integer',
    ];

    // Many-to-One: TeacherCourse belongs to FacultyMember
    public function teacher()
    {
        return $this->belongsTo(FacultyMember::class, 'teacher_id');
    }

    // Many-to-One: TeacherCourse belongs to Course
    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
