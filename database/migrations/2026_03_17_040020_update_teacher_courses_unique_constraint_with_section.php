<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_courses', function (Blueprint $table) {
            $table->dropUnique('tc_semester_course_teacher_type_day_room_unique');

            $table->unique(
                ['semester_id', 'course_id', 'teacher_id', 'session_type', 'day', 'room', 'section'],
                'tc_sem_course_teacher_type_day_room_section_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('teacher_courses', function (Blueprint $table) {
            $table->dropUnique('tc_sem_course_teacher_type_day_room_section_unique');

            $table->unique(
                ['semester_id', 'course_id', 'teacher_id', 'session_type', 'day', 'room'],
                'tc_semester_course_teacher_type_day_room_unique'
            );
        });
    }
};
