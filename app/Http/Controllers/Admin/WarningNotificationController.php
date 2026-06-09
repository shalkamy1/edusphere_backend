<?php

namespace App\Http\Controllers\Admin;

use App\Events\NewNotification;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin Warning Notification Controller
 *
 * Allows admins to send warning notifications to specific students.
 * The notification is persisted in DB and broadcast in real-time via Reverb.
 *
 * POST /api/v1/admin/students/{student}/send-warning
 */
class WarningNotificationController extends Controller
{
    /**
     * Send a warning notification to a student.
     */
    public function send(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'type'    => 'required|in:academic_warning,attendance_warning,at_risk_alert',
            'title'   => 'required|string|max:255',
            'message' => 'required|string|max:1000',
        ]);

        // Find the user linked to this student
        $user = $student->user;
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Student user account not found.',
            ], 404);
        }

        // Persist notification
        $notification = Notification::create([
            'user_id'    => $user->id,
            'type'       => $validated['type'],
            'title'      => $validated['title'],
            'body'       => $validated['message'],
            'data'       => [
                'sent_by'    => $request->user()->name,
                'student_id' => $student->id,
            ],
            'read_at'    => null,
            'created_at' => now(),
        ]);

        // Broadcast in real-time via Reverb
        broadcast(new NewNotification($notification));

        return response()->json([
            'success' => true,
            'message' => "Warning sent to {$user->name} successfully.",
            'data'    => [
                'notification_id' => $notification->id,
                'student_name'    => $user->name,
            ],
        ]);
    }
}
