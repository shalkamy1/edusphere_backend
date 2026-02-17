<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentCourse extends Model
{
    use HasFactory;

    protected $table = 'student_courses';

    protected $fillable = [
        'student_id',
        'teacher_course_id',
        'status',
        'grade',
        'registered_at',
    ];

    protected $casts = [
        'grade' => 'decimal:2',
        'registered_at' => 'datetime',
        'teacher_course_id' => 'integer',
    ];

    // ── Relationships ──────────────────────────────────

    /** Student who registered */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /** The specific section / course offering */
    public function teacherCourse()
    {
        return $this->belongsTo(TeacherCourse::class);
    }
}
