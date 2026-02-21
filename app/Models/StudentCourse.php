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
        'total_score',
        'letter_grade',
        'grade_points',
        'registered_at',
    ];

    protected $casts = [
        'total_score'       => 'decimal:2',
        'grade_points'      => 'decimal:2',
        'registered_at'     => 'datetime',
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

    /** Individual component scores for this enrollment */
    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    // ── Scopes ─────────────────────────────────────────

    /** Enrollments where the student passed */
    public function scopePassed($query)
    {
        return $query->where('status', 'completed');
    }

    /** Enrollments where the student failed */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
