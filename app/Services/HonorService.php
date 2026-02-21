<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentCourse;

class HonorService
{
    protected GpaService $gpaService;

    public function __construct(GpaService $gpaService)
    {
        $this->gpaService = $gpaService;
    }

    // ── Check Eligibility (Read-Only) ───────────────────

    /**
     * Determine whether a student is eligible for graduation honors.
     *
     * Rules:
     *  1. CGPA > 3.0 in EVERY academic semester
     *  2. Student must NOT have failed any course
     *
     * This method does NOT modify the database.
     *
     * @return array{eligible: bool, reasons: array}
     */
    public function isEligibleForHonor(int $studentId): array
    {
        $student = Student::findOrFail($studentId);
        $reasons = [];

        // If already marked ineligible, return immediately
        if (!$student->is_honor_eligible) {
            return [
                'eligible' => false,
                'reasons'  => ['Student was previously marked as not eligible for honors.'],
            ];
        }

        // Rule 1: Check for any failed courses
        $failedCount = StudentCourse::where('student_id', $studentId)
            ->where('status', 'failed')
            ->count();

        if ($failedCount > 0) {
            $reasons[] = "Student has failed {$failedCount} course(s).";
        }

        // Rule 2: Check GPA > 3.0 in every semester
        $semesterIds = StudentCourse::where('student_id', $studentId)
            ->whereIn('status', ['completed', 'failed'])
            ->whereNotNull('grade_points')
            ->join('teacher_courses', 'student_courses.teacher_course_id', '=', 'teacher_courses.id')
            ->select('teacher_courses.semester_id')
            ->distinct()
            ->pluck('semester_id');

        foreach ($semesterIds as $semesterId) {
            $gpaData = $this->gpaService->calculateSemesterGpa($studentId, $semesterId);

            if ($gpaData['gpa'] <= 3.0 && $gpaData['total_credits'] > 0) {
                $reasons[] = "Semester ID {$semesterId}: GPA is {$gpaData['gpa']} (must be above 3.0).";
            }
        }

        return [
            'eligible' => empty($reasons),
            'reasons'  => $reasons,
        ];
    }

    // ── Check & Update (Mutating) ───────────────────────

    /**
     * Check honor eligibility and update the student's record.
     * Once set to false, it CANNOT be reverted to true.
     *
     * @return bool Current honor eligibility status
     */
    public function checkAndUpdateHonorEligibility(int $studentId): bool
    {
        $student = Student::findOrFail($studentId);

        // Once ineligible, never eligible again
        if (!$student->is_honor_eligible) {
            return false;
        }

        $result = $this->isEligibleForHonor($studentId);

        if (!$result['eligible']) {
            $student->update(['is_honor_eligible' => false]);
            return false;
        }

        return true;
    }
}
