<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('has_lab')->default(false)->after('description');
            $table->unsignedSmallInteger('exam_duration_override')
                  ->nullable()
                  ->after('has_lab')
                  ->comment('Faculty Council override for written exam duration in minutes. NULL = use default rule.');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['has_lab', 'exam_duration_override']);
        });
    }
};
