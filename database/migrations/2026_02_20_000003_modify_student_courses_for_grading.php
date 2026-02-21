<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_courses', function (Blueprint $table) {
            // Drop the old single-value grade column
            $table->dropColumn('grade');

            // Add structured grading result columns
            $table->decimal('total_score', 5, 2)
                  ->nullable()
                  ->after('status')
                  ->comment('Computed total out of 100');

            $table->string('letter_grade', 3)
                  ->nullable()
                  ->after('total_score')
                  ->comment('e.g. A+, A, B+, B, C+, C, D+, D, E, F');

            $table->decimal('grade_points', 3, 2)
                  ->nullable()
                  ->after('letter_grade')
                  ->comment('GPA point value 0.00–4.00');
        });
    }

    public function down(): void
    {
        Schema::table('student_courses', function (Blueprint $table) {
            $table->dropColumn(['total_score', 'letter_grade', 'grade_points']);

            // Restore the original grade column
            $table->decimal('grade', 5, 2)->nullable()->after('status');
        });
    }
};
