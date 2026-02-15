<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles;

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    protected $fillable = [
        'name',
        'email',
        'password',
 
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
protected $guard_name = 'api';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // One-to-One: User has one Student
    public function student()
    {
        return $this->hasOne(Student::class);
    }

    // One-to-One: User has one FacultyMember
    public function facultyMember()
    {
        return $this->hasOne(FacultyMember::class);
    }

    // One-to-One: User has one StudentAffair
    public function studentAffair()
    {
        return $this->hasOne(StudentAffair::class);
    }
}
