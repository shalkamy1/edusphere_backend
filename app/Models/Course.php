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
        'has_lab',
        'exam_duration_override',
    ];

    protected $casts = [
        'credit_hours'           => 'integer',
        'has_lab'                => 'boolean',
        'exam_duration_override' => 'integer',
    ];

    // ── Accessors ─────────────────────────────────────

    /**
     * Written exam duration in minutes.
     * Priority: Faculty Council override > credit-hours rule.
     *   - 2 credit-hours → 60 min
     *   - otherwise      → 120 min
     */
    public function getExamDurationAttribute(): int
    {
        return $this->exam_duration_override
            ?? ($this->credit_hours == 2 ? 60 : 120);
    }

    // Many-to-Many: Course has many FacultyMembers through TeacherCourse
    public function teachers()
    {
        return $this->belongsToMany(FacultyMember::class, 'teacher_courses', 'course_id', 'teacher_id')
            ->withPivot(['semester_id', 'schedule', 'capacity', 'session_type', 'room'])
            ->withTimestamps();
    }

    // One-to-Many: Course has many CourseMaterials
    public function materials()
    {
        return $this->hasMany(CourseMaterial::class);
    }

    // One-to-Many: Course has many TeacherCourses (offerings)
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

    // One-to-Many: Course belongs to many programs at different levels
    public function programs()
    {
        return $this->hasMany(CourseProgram::class);
    }
}
