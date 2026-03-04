<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semesters')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('faculty_members')->onDelete('cascade');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->time('schedule')->nullable();
            $table->integer('capacity')->default(30);
            $table->integer('duration')->default(120); // session duration in minutes, set by admin
            $table->enum('session_type', ['lecture', 'lab', 'tutorial', 'seminar']);
            $table->string('section')->nullable();
            $table->timestamps();

            // A teacher can only teach the same course+session_type once per semester
            $table->unique(
                ['semester_id', 'course_id', 'teacher_id', 'session_type'],
                'tc_semester_course_teacher_type_unique'
            );

            // Fast lookups for "all sections of course X in semester Y"
            $table->index(['semester_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_courses');
    }
};
