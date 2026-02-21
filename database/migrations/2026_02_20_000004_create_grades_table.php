<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_course_id')
                  ->constrained('student_courses')
                  ->onDelete('cascade');

            $table->foreignId('grade_component_id')
                  ->constrained('grade_components')
                  ->onDelete('cascade');

            $table->decimal('score', 5, 2)
                  ->comment('Raw marks earned. App enforces score <= grade_component.max_score');

            $table->text('remarks')->nullable();
            $table->timestamps();

            // Each student gets exactly one score per component
            $table->unique(
                ['student_course_id', 'grade_component_id'],
                'grades_student_component_unique'
            );

            // Fast lookups
            $table->index('student_course_id', 'grades_student_course_idx');
            $table->index('grade_component_id', 'grades_component_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
