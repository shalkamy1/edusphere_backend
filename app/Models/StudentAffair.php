<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentAffair extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department',
    ];

    // One-to-One: StudentAffair belongs to User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // One-to-Many: StudentAffair has many StudentRequests
    public function studentRequests()
    {
        return $this->hasMany(StudentRequest::class);
    }
}
