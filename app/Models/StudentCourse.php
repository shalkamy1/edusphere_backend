<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class StudentCourse extends Pivot
{
    use HasFactory;

    protected $table = 'student_courses';

    public $incrementing = true;

    protected $fillable = [
        'student_id',
        'course_id',
        'attendance',
        'status',
        'grade',
        'registered_at',
    ];

    protected $casts = [
        'attendance' => 'integer',
        'grade' => 'decimal:2',
        'registered_at' => 'datetime',
    ];

    // Many-to-One: StudentCourse belongs to Student
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // Many-to-One: StudentCourse belongs to Course
    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
