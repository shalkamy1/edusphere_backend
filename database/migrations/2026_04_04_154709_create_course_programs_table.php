<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('course_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('program')->nullable();
            $table->integer('level')->default(1);
            $table->timestamps();
        });

        // Migrate existing level and program from courses to course_programs
        $courses = DB::table('courses')->get();
        $recordsToInsert = [];
        foreach ($courses as $course) {
            $recordsToInsert[] = [
                'course_id' => $course->id,
                'program' => $course->program ?? null, // property extraction is safe with DB facade stdClass
                'level' => $course->level ?? 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        
        if (!empty($recordsToInsert)) {
            DB::table('course_programs')->insert($recordsToInsert);
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['level', 'program']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->integer('level')->default(1)->after('title');
            $table->string('program')->nullable()->after('level');
        });

        // Restore level and program from course_programs (picking the first one for each course)
        $coursePrograms = DB::table('course_programs')->get()->groupBy('course_id');
        foreach ($coursePrograms as $courseId => $programs) {
            $first = $programs->first();
            DB::table('courses')->where('id', $courseId)->update([
                'level' => $first->level,
                'program' => $first->program,
            ]);
        }

        Schema::dropIfExists('course_programs');
    }
};
