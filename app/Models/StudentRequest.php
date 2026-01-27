<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'student_affair_id',
        'request_type',
        'details',
        'status',
        'comment',
    ];

    // Many-to-One: StudentRequest belongs to Student
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // Many-to-One: StudentRequest belongs to StudentAffair
    public function studentAffair()
    {
        return $this->belongsTo(StudentAffair::class);
    }
}
