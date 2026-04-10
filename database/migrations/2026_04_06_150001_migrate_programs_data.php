<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add program_id to students and course_programs
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
        });

        Schema::table('course_programs', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
        });

        // 2. Extract and insert unique programs
        $studentPrograms = DB::table('students')->distinct()->pluck('program')->filter();
        $courseProgramsRecords = DB::table('course_programs')->distinct()->pluck('program')->filter();
        
        $uniquePrograms = collect($studentPrograms)->merge($courseProgramsRecords)->unique();
        
        foreach ($uniquePrograms as $programName) {
            if ($programName) {
                DB::table('programs')->updateOrInsert(
                    ['name' => $programName],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        // 3. Update program_id based on string program
        $programs = DB::table('programs')->get();
        foreach ($programs as $program) {
            DB::table('students')->where('program', $program->name)->update(['program_id' => $program->id]);
            DB::table('course_programs')->where('program', $program->name)->update(['program_id' => $program->id]);
        }

        // 4. Drop old program columns
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('program');
        });

        Schema::table('course_programs', function (Blueprint $table) {
            $table->dropColumn('program');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('program')->nullable();
        });

        Schema::table('course_programs', function (Blueprint $table) {
            $table->string('program')->nullable();
        });

        $programs = DB::table('programs')->get();
        foreach ($programs as $program) {
            DB::table('students')->where('program_id', $program->id)->update(['program' => $program->name]);
            DB::table('course_programs')->where('program_id', $program->id)->update(['program' => $program->name]);
        }

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['program_id']);
            $table->dropColumn('program_id');
        });

        Schema::table('course_programs', function (Blueprint $table) {
            $table->dropForeign(['program_id']);
            $table->dropColumn('program_id');
        });
    }
};
