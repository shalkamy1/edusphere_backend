<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->boolean('is_honor_eligible')
                  ->default(true)
                  ->after('level')
                  ->comment('Set to false if student fails any course or has semester GPA <= 3.0. Cannot revert.');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('is_honor_eligible');
        });
    }
};
