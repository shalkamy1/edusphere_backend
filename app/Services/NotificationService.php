<?php

namespace App\Services;

use App\Events\NewNotification;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * NotificationService
 *
 * Central service for creating and broadcasting notifications in EduSphere.
 *
 * Usage examples:
 *
 * // Send to a specific user (student enrolled in a course):
 * app(NotificationService::class)->send(
 *     user: $student->user,
 *     type: Notification::TYPE_COURSE_ENROLLED,
 *     title: 'Course Enrolled',
 *     body: "You've been enrolled in {$course->name}.",
 *     data: ['course_id' => $course->id, 'course_name' => $course->name]
 * );
 *
 * // Broadcast to all students (admin announcement):
 * app(NotificationService::class)->broadcastToRole(
 *     role: 'student',
 *     type: Notification::TYPE_ANNOUNCEMENT,
 *     title: 'University Announcement',
 *     body: 'Final exams schedule has been published.',
 *     data: ['sender' => 'Admin', 'link' => '/records']
 * );
 */
class NotificationService
{
    /**
     * Send a notification to a SINGLE user.
     *
     * Steps:
     *  1. Persist the notification to the DB
     *  2. Fire the broadcast event (picked up by queue worker → Reverb → clients)
     *
     * @param User   $user  The recipient user (any role)
     * @param string $type  One of Notification::TYPE_* constants
     * @param string $title Short notification title (shown in bell)
     * @param string $body  Detailed notification message
     * @param array  $data  Optional JSON payload (course_id, grade, etc.)
     *
     * @return Notification The newly created DB record
     */
    public function send(
        User   $user,
        string $type,
        string $title,
        string $body,
        array  $data = []
    ): Notification {
        // 1. Save to database
        $notification = Notification::create([
            'user_id'    => $user->id,
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'data'       => $data,
            'read_at'    => null,
            'created_at' => now(),
        ]);

        // 2. Broadcast via Laravel Reverb (queued)
        //    Fails gracefully if Reverb is not running (broadcast goes to queue)
        try {
            broadcast(new NewNotification($notification));
        } catch (\Throwable $e) {
            // Don't fail the whole request if broadcasting fails
            // The notification is already saved in DB — user can still see it
            Log::warning('Notification broadcast failed', [
                'notification_id' => $notification->id,
                'user_id'         => $user->id,
                'error'           => $e->getMessage(),
            ]);
        }

        return $notification;
    }

    /**
     * Broadcast a notification to ALL users with a specific role.
     *
     * Used by admins to send announcements or by the system to alert all doctors.
     *
     * @param string $role    Spatie role name: 'student', 'doctor', 'admin'
     * @param string $type    One of Notification::TYPE_* constants
     * @param string $title   Notification title
     * @param string $body    Notification body
     * @param array  $data    Optional extra payload
     *
     * @return int Number of users notified
     */
    public function broadcastToRole(
        string $role,
        string $type,
        string $title,
        string $body,
        array  $data = []
    ): int {
        // Get all users with the given role (using Spatie's HasRoles)
        $users = User::role($role)->get();

        foreach ($users as $user) {
            $this->send($user, $type, $title, $body, $data);
        }

        Log::info("Notification broadcast to role '{$role}'", [
            'type'       => $type,
            'title'      => $title,
            'user_count' => $users->count(),
        ]);

        return $users->count();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // ── Convenience Shorthand Methods ────────────────────────────────────────
    // These make it easy to send specific notification types from controllers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Notify a student that they've been enrolled in a course.
     */
    public function notifyCourseEnrolled(User $student, int $courseId, string $courseName): Notification
    {
        return $this->send(
            user:  $student,
            type:  Notification::TYPE_COURSE_ENROLLED,
            title: 'Course Enrolled ✅',
            body:  "You have been successfully enrolled in {$courseName}.",
            data:  ['course_id' => $courseId, 'course_name' => $courseName]
        );
    }

    /**
     * Notify a student that a grade has been published for their course.
     */
    public function notifyGradePublished(User $student, int $courseId, string $courseName, ?float $grade = null): Notification
    {
        $body = $grade !== null
            ? "Your grade for {$courseName} has been published: {$grade}%"
            : "Your grade for {$courseName} has been published. Check your records.";

        return $this->send(
            user:  $student,
            type:  Notification::TYPE_GRADE_PUBLISHED,
            title: 'Grade Published 📊',
            body:  $body,
            data:  ['course_id' => $courseId, 'course_name' => $courseName, 'grade' => $grade]
        );
    }

    /**
     * Send an announcement to all users with a specific role.
     * Typically called by admin.
     */
    public function sendAnnouncement(string $role, string $title, string $body, array $data = []): int
    {
        $data['target_role'] = $role;
        return $this->broadcastToRole($role, Notification::TYPE_ANNOUNCEMENT, $title, $body, $data);
    }

    /**
     * Alert a doctor that a student in their course is academically at risk.
     */
    public function notifyAtRisk(User $doctor, int $studentId, string $studentName, float $cgpa): Notification
    {
        return $this->send(
            user:  $doctor,
            type:  Notification::TYPE_AT_RISK_ALERT,
            title: '⚠️ Student At Risk',
            body:  "{$studentName} has a CGPA of {$cgpa} and may be at academic risk.",
            data:  ['student_id' => $studentId, 'student_name' => $studentName, 'cgpa' => $cgpa]
        );
    }

    /**
     * Notify a student of a new AI course recommendation.
     */
    public function notifyRecommendation(User $student, array $courseIds, string $reason = ''): Notification
    {
        return $this->send(
            user:  $student,
            type:  Notification::TYPE_RECOMMENDATION,
            title: '🎯 Course Recommendation',
            body:  $reason ?: 'New course recommendations are available for you.',
            data:  ['course_ids' => $courseIds, 'reason' => $reason]
        );
    }

    /**
     * Notify a student of a new chatbot reply / message.
     */
    public function notifyChatMessage(User $student, string $preview): Notification
    {
        return $this->send(
            user:  $student,
            type:  Notification::TYPE_CHAT_MESSAGE,
            title: '💬 AI Assistant',
            body:  $preview,
            data:  []
        );
    }
}
