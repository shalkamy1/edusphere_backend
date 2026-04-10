<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentCourse;
use App\Models\TeacherCourse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TimetableController extends Controller
{
    /**
     * Get the full weekly timetable for the authenticated student.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        if (!$user || !$user->hasRole('student') || !$user->student) {
            return response()->json(['success' => false, 'message' => 'Unauthorized or missing student profile.'], 403);
        }

        $studentId = $user->student->id;

        // Fetch enrolled courses for the student, including the teacher_course details
        $enrolledCourses = StudentCourse::with(['teacherCourse.course', 'teacherCourse.teacher.user'])
            ->where('student_id', $studentId)
            ->where('status', 'enrolled')
            ->get();

        // Organize the schedule by day of the week
        $schedule = [
            'Sunday' => [],
            'Monday' => [],
            'Tuesday' => [],
            'Wednesday' => [],
            'Thursday' => [],
            'Friday' => [],
            'Saturday' => [],
        ];

        foreach ($enrolledCourses as $enrollment) {
            $tc = $enrollment->teacherCourse;
            if (!$tc || !$tc->day) {
                continue; // some courses might not have a schedule yet
            }

            // Capitalize day carefully to match keys
            $day = ucfirst(strtolower($tc->day));
            if (!isset($schedule[$day])) {
                $schedule[$day] = []; // fallback if some weird string
            }

            $schedule[$day][] = [
                'course_code'  => $tc->course->code ?? '',
                'course_name'  => $tc->course->title ?? '',
                'instructor'   => $tc->teacher->user->name ?? '',
                'room'         => $tc->room ?? 'TBA',
                'time'         => $tc->schedule ? Carbon::parse($tc->schedule)->format('H:i') : 'TBA',
                'duration'     => $tc->getDurationInMinutes(),
                'session_type' => ucfirst($tc->session_type ?? 'Lecture'),
                'section'      => $tc->section ?? '',
            ];
        }

        // Sort each day's classes by time
        foreach ($schedule as $day => &$classes) {
            usort($classes, function ($a, $b) {
                return strcmp($a['time'], $b['time']);
            });
        }

        return response()->json([
            'success' => true,
            'data'    => $schedule,
        ]);
    }

    /**
     * Get today's classes for the dashboard.
     */
    public function today(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        if (!$user || !$user->hasRole('student') || !$user->student) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $studentId = $user->student->id;
        $todayStr = Carbon::now()->format('l'); // 'Monday'

        $enrolledCourses = StudentCourse::with(['teacherCourse.course', 'teacherCourse.teacher.user'])
            ->where('student_id', $studentId)
            ->where('status', 'enrolled')
            ->whereHas('teacherCourse', function ($q) use ($todayStr) {
                // MySQL matching might be case insensitive, but let's be strict
                $q->where('day', strtolower($todayStr))
                  ->orWhere('day', ucfirst(strtolower($todayStr)))
                  ->orWhere('day', strtoupper($todayStr));
            })
            ->get();

        $classesToday = $enrolledCourses->map(function ($enrollment) {
            $tc = $enrollment->teacherCourse;
            return [
                'course_code'  => $tc->course->code ?? '',
                'course_name'  => $tc->course->title ?? '',
                'instructor'   => $tc->teacher->user->name ?? '',
                'room'         => $tc->room ?? 'TBA',
                'time'         => $tc->schedule ? Carbon::parse($tc->schedule)->format('H:i') : 'TBA',
                'duration'     => $tc->getDurationInMinutes(),
                'session_type' => ucfirst($tc->session_type ?? 'Lecture'),
            ];
        })->sortBy('time')->values();

        return response()->json([
            'success' => true,
            'data'    => $classesToday,
        ]);
    }
}
