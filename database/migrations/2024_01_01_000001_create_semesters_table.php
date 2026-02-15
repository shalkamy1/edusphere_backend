<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->string('name');                          // e.g., "Fall 2025", "Spring 2026"
            $table->enum('type', ['Fall', 'Spring', 'Summer']);
            $table->string('academic_year');                 // e.g., "2025/2026"
            $table->date('start_date');
            $table->date('end_date');
            $table->date('registration_start_date');
            $table->date('registration_end_date');
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            // Indexes for common queries
            $table->index('type');
            $table->index('academic_year');
            $table->index('is_active');
            $table->index(['start_date', 'end_date']);
            $table->index(['registration_start_date', 'registration_end_date']);
            
            // Unique constraint to prevent duplicate semesters
            $table->unique(['type', 'academic_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semesters');
    }
};
