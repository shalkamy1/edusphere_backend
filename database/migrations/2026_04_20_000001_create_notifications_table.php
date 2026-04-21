<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Create the notifications table for EduSphere.
 *
 * This table stores all in-app notifications for every user (student, doctor, admin).
 * It is designed to be Flutter-friendly: the payload mirrors the Pusher broadcast format.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edusphere_notifications', function (Blueprint $table) {
            $table->id();

            // The user who receives this notification
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Notification type — drives icon & routing on both React and Flutter
            $table->enum('type', [
                'course_enrolled',  // Student enrolled in a course
                'grade_published',  // A grade was published
                'announcement',     // Admin/Doctor broadcast announcement
                'chat_message',     // New chatbot message / reply
                'recommendation',   // AI course recommendation
                'at_risk_alert',    // Academic risk alert (doctors only)
            ]);

            // Human-readable notification title (shown in bell & push notification)
            $table->string('title');

            // Notification body / detail text
            $table->text('body');

            /**
             * JSON payload — flexible extra data per notification type.
             *
             * Examples:
             *   course_enrolled:  { "course_id": 5, "course_name": "Math 301" }
             *   grade_published:  { "course_id": 5, "grade": 95, "component": "Midterm" }
             *   at_risk_alert:    { "student_id": 12, "student_name": "Ahmed", "cgpa": 1.8 }
             *   announcement:     { "target_role": "student", "sender": "Dr. Hassan" }
             *   recommendation:   { "course_ids": [3, 7], "reason": "Improves CGPA" }
             */
            $table->json('data')->nullable();

            // NULL = unread, ISO datetime string = when it was read
            $table->timestamp('read_at')->nullable();

            // created_at only — no updated_at (notifications are immutable once created)
            $table->timestamp('created_at')->useCurrent();

            // ── Indexes ─────────────────────────────────────────────────────────
            // Most queries are: "get unread notifications for user X ordered by newest"
            $table->index(['user_id', 'read_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edusphere_notifications');
    }
};
