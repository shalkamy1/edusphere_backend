<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('student_affair_id')->nullable()->constrained('student_affairs')->onDelete('set null');
            $table->enum('request_type', ['transcript', 'certificate', 'leave', 'complaint', 'other']);
            $table->text('details')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'processing']);
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_requests');
    }
};
