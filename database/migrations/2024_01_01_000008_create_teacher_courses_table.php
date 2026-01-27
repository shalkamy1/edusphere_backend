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
            $table->foreignId('teacher_id')->constrained('faculty_members')->onDelete('cascade');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->time('schedule')->nullable();
            $table->integer('capacity')->default(30);
            $table->enum('session_type', ['lecture', 'lab', 'tutorial', 'seminar']);
            $table->timestamps();
            
            $table->unique(['teacher_id', 'course_id', 'session_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_courses');
    }
};
