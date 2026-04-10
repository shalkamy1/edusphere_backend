<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentCourse;
use App\Services\GpaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class WarningController extends Controller
{
    protected GpaService $gpaService;

    public function __construct(GpaService $gpaService)
    {
        $this->gpaService = $gpaService;
    }

    /**
     * Dynamically generate and return academic/attendance warnings.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->student) {
            return response()->json(['success' => false, 'message' => 'Student profile not found.'], 403);
        }

        $studentId = $user->student->id;
        $warnings = [];
        $warningIdCounter = 1;

        // 1. Academic Warning Logic
        try {
            $cgpaData = $this->gpaService->calculateCgpa($studentId);
            $cgpa = $cgpaData['cgpa'] ?? 0;

            if ($cgpa > 0 && $cgpa < 2.0) {
                $warnings[] = [
                    'id'       => $warningIdCounter++,
                    'type'     => 'Academic Warning',
                    'subject'  => 'Overall GPA',
                    'color'    => '#f44336', // Red
                    'desc'     => "Your current GPA is {$cgpa}. Students with a GPA below 2.0 are placed on academic probation.",
                    'date'     => Carbon::now()->format('d M Y'),
                    'severity' => 'High',
                ];
            } elseif ($cgpa >= 2.0 && $cgpa < 2.3) {
                $warnings[] = [
                    'id'       => $warningIdCounter++,
                    'type'     => 'Academic Notice',
                    'subject'  => 'Overall GPA Monitoring',
                    'color'    => '#ff9100', // Orange
                    'desc'     => "Your current GPA is {$cgpa}. Please aim to improve your performance to maintain good academic standing.",
                    'date'     => Carbon::now()->format('d M Y'),
                    'severity' => 'Medium',
                ];
            }
        } catch (\Exception $e) {
            // Ignore if GPA can't be calculated yet
        }

        // 2. Attendance Warning Logic
        // Since detailed attendance is derived from attendance sessions, we will do a basic check
        // for enrolled courses mock-style or derived from sessions if applicable.
        // For now, if the student has failed courses or dropped courses recently, flag that.
        $failedCourses = StudentCourse::with('teacherCourse.course')
            ->where('student_id', $studentId)
            ->where('status', 'failed')
            ->get();

        foreach ($failedCourses as $fc) {
            $courseName = $fc->teacherCourse && $fc->teacherCourse->course ? $fc->teacherCourse->course->course_name : 'Unknown Course';
            $warnings[] = [
                'id'       => $warningIdCounter++,
                'type'     => 'Course Failure',
                'subject'  => $courseName,
                'color'    => '#d32f2f', // Dark Red
                'desc'     => 'You have failed this course in a previous term. Please consult your advisor to retake it.',
                'date'     => $fc->updated_at ? clone $fc->updated_at->format('d M Y') : Carbon::now()->format('d M Y'),
                'severity' => 'High',
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => $warnings,
        ]);
    }
}
