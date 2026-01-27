<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentPhone extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'phone',
    ];

    // Many-to-One: StudentPhone belongs to Student
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
