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
        'is_honor_eligible',
    ];

    protected $casts = [
        'credit_hours'      => 'integer',
        'level'             => 'integer',
        'is_honor_eligible' => 'boolean',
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

    // One-to-Many: Student has many registrations (StudentCourses)
    public function studentCourses()
    {
        return $this->hasMany(StudentCourse::class);
    }
}
