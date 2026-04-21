<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class User extends Authenticatable implements HasMedia
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles, InteractsWithMedia;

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

    protected $appends = ['profile_picture_url'];

    public function getProfilePictureUrlAttribute()
    {
        return $this->getFirstMediaUrl('profile_pictures') ?: null;
    }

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

    // One-to-Many: User has many Notifications
    public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class)->orderByDesc('created_at');
    }
}
