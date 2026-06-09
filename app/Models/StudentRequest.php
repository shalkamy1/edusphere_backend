<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class StudentRequest extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'student_id',
        'student_affair_id',
        'request_type',
        'details',
        'status',
        'comment',
    ];

    protected $appends = ['attachment_url'];

    public function getAttachmentUrlAttribute()
    {
        return $this->getFirstMediaUrl('attachments');
    }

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
