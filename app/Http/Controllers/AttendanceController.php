<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Student;
use App\Models\StudentCourse;
use App\Models\TeacherCourse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AttendanceController extends Controller
{
    /**
     * Get all attendance sessions for a specific section.
     */
    public function getSessions(TeacherCourse $teacherCourse): JsonResponse
    {
        $sessions = AttendanceSession::withCount('attendances')
            ->where('teacher_course_id', $teacherCourse->id)
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $sessions,
        ]);
    }

    /**
     * Generate a new attendance session and return the QR token.
     */
    public function generateSession(Request $request, TeacherCourse $teacherCourse): JsonResponse
    {
        $request->validate([
            'date' => 'required|date',
            'expires_in_minutes' => 'nullable|integer|min:1|max:480', // Default: lives for 2 hours if not specified
        ]);

        $expiresAt = $request->filled('expires_in_minutes') 
            ? now()->addMinutes($request->expires_in_minutes) 
            : now()->addHours(2);

        $session = AttendanceSession::create([
            'teacher_course_id' => $teacherCourse->id,
            'date' => $request->date,
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Attendance session created.',
            'data' => $session,
        ]);
    }

    /**
     * Get details for a specific session including who attended.
     */
    public function getSessionDetails(AttendanceSession $attendanceSession): JsonResponse
    {
        $attendanceSession->load([
            'attendances.student.user'
        ]);

        return response()->json([
            'success' => true,
            'data' => $attendanceSession,
        ]);
    }

    /**
     * Refresh (rotate) the QR token for an active session.
     */
    public function refreshToken(AttendanceSession $attendanceSession): JsonResponse
    {
        if ($attendanceSession->isExpired()) {
            return response()->json(['message' => 'Cannot refresh an expired session.'], 400);
        }

        $attendanceSession->update([
            'token' => (string) \Illuminate\Support\Str::uuid(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $attendanceSession->fresh(),
        ]);
    }

    /**
     * Student scans the QR token to record attendance.
     */
    public function scanQR(Request $request): JsonResponse
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        /** @var \App\Models\User $user */
        $user = auth()->user();
        $user->load('student');

        if (!$user->student) {
            return response()->json(['message' => 'Only students can scan attendance QR codes.'], 403);
        }

        $student = $user->student;

        // Find the active session by token
        $session = AttendanceSession::where('token', $request->token)->first();

        if (!$session) {
            return response()->json(['message' => 'Invalid attendance QR code.'], 404);
        }

        if ($session->isExpired()) {
            return response()->json(['message' => 'This attendance session has expired.'], 400);
        }

        // Verify the student is enrolled in this course section
        $isEnrolled = StudentCourse::where('student_id', $student->id)
            ->where('teacher_course_id', $session->teacher_course_id)
            ->whereIn('status', ['enrolled', 'completed']) // Technically 'enrolled' is what matters
            ->exists();

        if (!$isEnrolled) {
            return response()->json(['message' => 'You are not enrolled in this course section.'], 403);
        }

        // Check if student already recorded attendance for this session
        $alreadyAttended = Attendance::where('attendance_session_id', $session->id)
            ->where('student_id', $student->id)
            ->exists();

        if ($alreadyAttended) {
            return response()->json(['message' => 'You have already recorded your attendance for this session.'], 409);
        }

        // Record attendance
        $attendance = Attendance::create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'present',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Attendance recorded successfully.',
            'data' => $attendance->load('session.teacherCourse.course.programs', 'session.teacherCourse.teacher.user'),
        ]);
    }

    /**
     * Get the authenticated student's personal attendance history.
     */
    public function getStudentAttendance(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $user->load('student');

        if (!$user->student) {
            return response()->json(['message' => 'Only students can view attendance records.'], 403);
        }

        $student = $user->student;

        $records = Attendance::with([
                'session.teacherCourse.course',
                'session.teacherCourse.teacher.user',
            ])
            ->where('student_id', $student->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($record) {
                $tc = $record->session->teacherCourse ?? null;
                return [
                    'id'           => $record->id,
                    'status'       => $record->status,
                    'recorded_at'  => $record->created_at,
                    'session_date' => optional($record->session->date)->toDateString(),
                    'course_code'  => $tc?->course?->code,
                    'course_name'  => $tc?->course?->name,
                    'room'         => $tc?->room,
                    'instructor'   => $tc?->teacher?->user?->name,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => $records,
        ]);
    }
}
