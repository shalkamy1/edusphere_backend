<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Student;
use App\Models\StudentCourse;
use Illuminate\Http\JsonResponse;

class CurriculumController extends Controller
{
    /**
     * Get the dynamically assembled curriculum structure and student progress.
     */
    public function show($studentId): JsonResponse
    {
        $student = Student::with('program')->findOrFail($studentId);

        // 1. Fetch all courses with their prerequisites
        // Only include general courses (program is null) or courses specific to the student's program
        $allCourses = Course::with(['prerequisites', 'programs' => function ($q) use ($student) {
            $q->where('program_id', $student->program_id)->orWhereNull('program_id');
        }])
        ->where(function($query) use ($student) {
            $query->whereHas('programs', function ($q) use ($student) {
                $q->where('program_id', $student->program_id)->orWhereNull('program_id');
            })->orWhereDoesntHave('programs');
        })
        ->get();

        $coursesDict = [];
        $levelGroups = [];

        foreach ($allCourses as $course) {
            $coursesDict[$course->code] = [
                'name' => $course->title,
                'credits' => $course->credit_hours,
                'prereqs' => $course->prerequisites->pluck('code')->toArray(),
                'color' => $this->getColorForCourse($course->code),
            ];

            // Group by level for schedule mapping
            $programConfig = $course->programs->firstWhere('program_id', $student->program_id) 
                             ?? $course->programs->firstWhere('program_id', null);
                             
            $level = $programConfig ? $programConfig->level : 1;

            if (!isset($levelGroups[$level])) {
                $levelGroups[$level] = [];
            }
            $levelGroups[$level][] = $course->code;
        }

        // 2. Build the SCHEDULE array dynamically based on levels
        $schedule = [];
        $yearLabels = [1 => 'First Year', 2 => 'Second Year', 3 => 'Third Year', 4 => 'Fourth Year', 5 => 'Fifth Year'];
        $baseYears = [1 => 2022, 2 => 2023, 3 => 2024, 4 => 2025, 5 => 2026];

        ksort($levelGroups);
        foreach ($levelGroups as $level => $codes) {
            $half = ceil(count($codes) / 2);
            $fallCourses = array_slice($codes, 0, $half);
            $springCourses = array_slice($codes, $half);

            $yearLabel = $yearLabels[$level] ?? ($level . 'th Year');
            $baseYear = $baseYears[$level] ?? (2021 + $level);

            $schedule[] = [
                'year' => $level,
                'label' => $yearLabel,
                'sems' => [
                    [
                        'id' => 'f' . substr($baseYear, 2),
                        'label' => 'Fall ' . $baseYear,
                        'courses' => $fallCourses
                    ],
                    [
                        'id' => 's' . substr($baseYear + 1, 2),
                        'label' => 'Spring ' . ($baseYear + 1),
                        'courses' => $springCourses
                    ],
                ],
                // Hide summer for senior year
                'summerLabel' => ($level < max(array_keys($levelGroups))) ? 'Summer ' . ($baseYear + 1) : null,
            ];
        }

        // 3. Evaluate student course statuses
        $enrollments = StudentCourse::with('teacherCourse.course.prerequisites')
            ->where('student_id', $studentId)
            ->get();

        $statuses = [];
        $failedCourses = [];
        $droppedCourses = [];

        foreach ($enrollments as $enum) {
            $course = $enum->teacherCourse->course ?? null;
            if (!$course) continue;

            $code = $course->code;

            // Ensure the course exists in coursesDict (important for courses taken outside current program or old courses)
            if (!isset($coursesDict[$code])) {
                $coursesDict[$code] = [
                    'name' => $course->title,
                    'credits' => $course->credit_hours,
                    'prereqs' => $course->prerequisites->pluck('code')->toArray(),
                    'color' => $this->getColorForCourse($code),
                ];
            }

            $cStat = $enum->status;
            $let = $enum->letter_grade;

            if ($cStat === 'completed' || in_array(substr($let ?? '', 0, 1), ['A', 'B', 'C', 'D'])) {
                $status = 'done';
            } elseif ($cStat === 'failed' || $let === 'F') {
                $status = 'failed';
                $failedCourses[] = $code;
            } elseif ($cStat === 'dropped' || $cStat === 'withdrawn') {
                $status = 'dropped';
                $droppedCourses[] = $code;
            } else {
                $status = 'prog';
            }

            $precedence = ['done' => 4, 'prog' => 3, 'failed' => 2, 'dropped' => 1];
            
            if (!isset($statuses[$code]) || $precedence[$status] > $precedence[$statuses[$code]]) {
                $statuses[$code] = $status;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'courses' => $coursesDict,
                'schedule' => $schedule,
                'statuses' => $statuses,
                'failed_courses' => array_values(array_unique($failedCourses)),
                'dropped_courses' => array_values(array_unique($droppedCourses)),
                'program' => $student->program?->name,
            ]
        ]);
    }

    /**
     * Map course codes to a consistent, attractive color palette
     */
    private function getColorForCourse($code)
    {
        $colors = ['#e53935', '#ff6d00', '#2979ff', '#9c27b0', '#607d8b', '#009688', '#fbc02d', '#8d6e63'];
        // Use a simple hash of the code to pick a stable color
        $hash = crc32($code);
        $index = abs($hash) % count($colors);
        return $colors[$index];
    }
}
