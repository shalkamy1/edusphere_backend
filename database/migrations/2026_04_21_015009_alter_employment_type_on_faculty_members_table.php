<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Alter table to accept ALL old and new enum values to avoid Data Truncated errors
        DB::statement("ALTER TABLE faculty_members MODIFY COLUMN employment_type ENUM('full_time', 'part_time', 'contract', 'professor', 'teacher_assistant') NOT NULL");

        // 2. Map existing data
        DB::table('faculty_members')
            ->where('employment_type', 'full_time')
            ->update(['employment_type' => 'professor']);
            
        DB::table('faculty_members')
            ->whereIn('employment_type', ['part_time', 'contract'])
            ->update(['employment_type' => 'teacher_assistant']);

        // 3. Remove old values from ENUM definition
        DB::statement("ALTER TABLE faculty_members MODIFY COLUMN employment_type ENUM('professor', 'teacher_assistant') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE faculty_members MODIFY COLUMN employment_type ENUM('full_time', 'part_time', 'contract', 'professor', 'teacher_assistant') NOT NULL");
    }
};
