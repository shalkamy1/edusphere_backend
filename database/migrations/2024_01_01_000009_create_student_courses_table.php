<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('teacher_course_id')->constrained('teacher_courses')->onDelete('cascade');
            $table->enum('status', ['enrolled', 'completed', 'dropped', 'failed']);
            $table->decimal('grade', 5, 2)->nullable();
            $table->timestamp('registered_at')->useCurrent();
            $table->timestamps();

            // A student can only register once per section
            $table->unique(['student_id', 'teacher_course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_courses');
    }
};
