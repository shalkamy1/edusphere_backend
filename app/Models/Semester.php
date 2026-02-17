<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'academic_year',
        'start_date',
        'end_date',
        'registration_start_date',
        'registration_end_date',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'registration_start_date' => 'date',
        'registration_end_date' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Scope: Get only active semester(s)
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if registration is currently open for this semester
     */
    public function isRegistrationOpen(): bool
    {
        $today = now()->startOfDay();
        
        return $this->is_active
            && $today->gte($this->registration_start_date)
            && $today->lte($this->registration_end_date);
    }

    // One-to-Many: Semester has many TeacherCourses (course offerings)
    public function teacherCourses()
    {
        return $this->hasMany(TeacherCourse::class);
    }
}
