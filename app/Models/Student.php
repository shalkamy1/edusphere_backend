<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'credit_hours',
        'program',
        'level',
    ];

    protected $casts = [
        'credit_hours' => 'integer',
        'level' => 'integer',
    ];

    // One-to-One: Student belongs to User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // One-to-Many: Student has many StudentPhones
    public function phones()
    {
        return $this->hasMany(StudentPhone::class);
    }

    // One-to-Many: Student has many StudentRequests
    public function requests()
    {
        return $this->hasMany(StudentRequest::class);
    }

    // Many-to-Many: Student has many Courses through StudentCourse
    public function courses()
    {
        return $this->belongsToMany(Course::class, 'student_courses')
            ->using(StudentCourse::class)
            ->withPivot(['attendance', 'status', 'grade', 'registered_at'])
            ->withTimestamps();
    }

    // One-to-Many: Student has many StudentCourses
    public function studentCourses()
    {
        return $this->hasMany(StudentCourse::class);
    }
}
