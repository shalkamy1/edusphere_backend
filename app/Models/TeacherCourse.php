<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TeacherCourse extends Model
{
    use HasFactory;

    protected $table = 'teacher_courses';

    protected $fillable = [
        'semester_id',
        'teacher_id',
        'course_id',
        'schedule',
        'day',
        'capacity',
        'duration',
        'session_type',
        'room',
        'section',
    ];

    protected $casts = [
        'schedule' => 'datetime:H:i',
        'capacity' => 'integer',
        'semester_id' => 'integer',
    ];

    // ── Relationships ──────────────────────────────────

    /** Semester this offering belongs to */
    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    /** Faculty member teaching this section */
    public function teacher()
    {
        return $this->belongsTo(FacultyMember::class, 'teacher_id');
    }

    /** Course catalog entry */
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /** Student registrations in this section */
    public function studentCourses()
    {
        return $this->hasMany(StudentCourse::class);
    }

    /** Grade breakdown components defined for this offering */
    public function gradeComponents()
    {
        return $this->hasMany(GradeComponent::class);
    }

    public function attendanceSessions()
    {
        return $this->hasMany(AttendanceSession::class, 'teacher_course_id');
    }

    // ── Accessors / Helpers ────────────────────────────

    public function enrolledCount(): int
    {
        if (array_key_exists('enrolled_count', $this->attributes)) {
            return (int) $this->attributes['enrolled_count'];
        }

        return $this->studentCourses()
            ->where('status', 'enrolled')
            ->count();
    }

    /** Whether the section still has capacity */
    public function hasAvailableCapacity(): bool
    {
        return $this->enrolledCount() < $this->capacity;
    }

    /**
     * Session duration in minutes (stored in the DB, set by admin).
     */
    public function getDurationInMinutes(): int
    {
        return $this->duration ?? 120;
    }

    /**
     * Session duration in hours (derived from stored minutes).
     */
    public function getSessionDurationInHours(): float
    {
        return $this->getDurationInMinutes() / 60;
    }
}
