<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeComponent extends Model
{
    use HasFactory;

    protected $table = 'grade_components';

    protected $fillable = [
        'teacher_course_id',
        'name',
        'type',
        'max_score',
        'weight_percentage',
        'is_active',
    ];

    protected $casts = [
        'max_score'         => 'decimal:2',
        'weight_percentage' => 'decimal:2',
        'is_active'         => 'boolean',
    ];

    // ── Relationships ──────────────────────────────────

    /** The course offering this component belongs to */
    public function teacherCourse()
    {
        return $this->belongsTo(TeacherCourse::class);
    }

    /** Individual student scores for this component */
    public function grades()
    {
        return $this->hasMany(Grade::class);
    }
}
