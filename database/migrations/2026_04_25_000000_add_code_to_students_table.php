<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add the column as nullable first so we don't break existing rows
        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('code')->nullable();
        });

        // 2. Populate the code for existing students without affecting current data
        $students = DB::table('students')->get();
        foreach ($students as $student) {
            // Generate a unique numeric code like 202600001
            $code = 202600000 + $student->id;
            DB::table('students')->where('id', $student->id)->update(['code' => $code]);
        }

        // 3. Make the column unique
        Schema::table('students', function (Blueprint $table) {
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
