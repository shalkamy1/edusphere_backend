<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_course_id')
                  ->constrained('teacher_courses')
                  ->onDelete('cascade');

            $table->string('name', 100); // e.g. "Midterm Exam", "Quiz 1", "Lab Exam"
            $table->enum('type', [
                'final_exam',
                'midterm',
                'quiz',
                'assignment',
                'participation',
                'lab_exam',
                'other',
            ]);
            $table->decimal('max_score', 5, 2);           // Maximum raw marks
            $table->decimal('weight_percentage', 5, 2);    // Contribution to final 100
            $table->boolean('is_active')->default(true);   // Soft-toggle
            $table->timestamps();

            // A component name must be unique within a course offering
            $table->unique(
                ['teacher_course_id', 'name'],
                'gc_teacher_course_name_unique'
            );

            // Fast lookup of all components for an offering
            $table->index('teacher_course_id', 'gc_teacher_course_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_components');
    }
};
