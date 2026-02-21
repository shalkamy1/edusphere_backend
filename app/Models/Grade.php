<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use HasFactory;

    protected $table = 'grades';

    protected $fillable = [
        'student_course_id',
        'grade_component_id',
        'score',
        'remarks',
    ];

    protected $casts = [
        'score' => 'decimal:2',
    ];

    // ── Relationships ──────────────────────────────────

    /** The student enrollment this grade belongs to */
    public function studentCourse()
    {
        return $this->belongsTo(StudentCourse::class);
    }

    /** The grade component being scored */
    public function gradeComponent()
    {
        return $this->belongsTo(GradeComponent::class);
    }
}
