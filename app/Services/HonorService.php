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

        // Rule 1: Check for any failed courses
        $failedCount = StudentCourse::where('student_id', $studentId)
            ->where('status', 'failed')
            ->count();

        if ($failedCount > 0) {
            $reasons[] = "Student has failed {$failedCount} course(s).";
        }

        // Rule 2: Check CGPA > 3.0
        $cgpaData = $this->gpaService->calculateCgpa($studentId);

        if ($cgpaData['cgpa'] <= 3.0 && $cgpaData['total_credits'] > 0) {
            $reasons[] = "CGPA is {$cgpaData['cgpa']} (must be above 3.0).";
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

        $result = $this->isEligibleForHonor($studentId);

        // Update the honor eligibility status based on the current calculation
        $student->update(['is_honor_eligible' => $result['eligible']]);

        return $result['eligible'];
    }
}
