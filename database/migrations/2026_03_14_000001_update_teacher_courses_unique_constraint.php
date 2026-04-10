<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_courses', function (Blueprint $table) {
            // Drop old constraint that doesn't account for day/section
            $table->dropUnique('tc_semester_course_teacher_type_unique');

            // New constraint: same teacher can teach same course+type on different days/sections
            $table->unique(
                ['semester_id', 'course_id', 'teacher_id', 'session_type', 'day', 'room'],
                'tc_semester_course_teacher_type_day_room_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('teacher_courses', function (Blueprint $table) {
            $table->dropUnique('tc_semester_course_teacher_type_day_room_unique');

            $table->unique(
                ['semester_id', 'course_id', 'teacher_id', 'session_type'],
                'tc_semester_course_teacher_type_unique'
            );
        });
    }
};
