<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_courses', function (Blueprint $table) {
            $table->enum('day', [
                'Saturday', 'Sunday', 'Monday', 'Tuesday',
                'Wednesday', 'Thursday',
            ])->nullable()->after('schedule');
        });
    }

    public function down(): void
    {
        Schema::table('teacher_courses', function (Blueprint $table) {
            $table->dropColumn('day');
        });
    }
};
