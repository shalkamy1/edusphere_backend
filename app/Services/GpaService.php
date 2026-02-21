<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentCourse;
use Illuminate\Support\Facades\DB;

class GpaService
{
    // ── Semester GPA ────────────────────────────────────

    /**
     * Calculate GPA for a student in a specific semester.
     *
     * GPA = Σ(credit_hours × grade_points) / Σ(credit_hours)
     *
     * @return array{gpa: float, total_credits: int, total_weighted: float, courses: array}
     */
    public function calculateSemesterGpa(int $studentId, int $semesterId): array
    {
        $enrollments = StudentCourse::with(['teacherCourse.course'])
            ->where('student_id', $studentId)
            ->whereHas('teacherCourse', fn($q) => $q->where('semester_id', $semesterId))
            ->whereIn('status', ['completed', 'failed'])
            ->whereNotNull('grade_points')
            ->get();

        return $this->computeGpa($enrollments);
    }

    // ── Cumulative GPA (CGPA) ───────────────────────────

    /**
     * Calculate CGPA across all semesters for a student.
     *
     * CGPA = Σ(credit_hours × grade_points for ALL courses) / Σ(credit_hours for ALL courses)
     *
     * @return array{cgpa: float, total_credits: int, total_weighted: float, semesters: array}
     */
    public function calculateCgpa(int $studentId): array
    {
        $enrollments = StudentCourse::with(['teacherCourse.course', 'teacherCourse.semester'])
            ->where('student_id', $studentId)
            ->whereIn('status', ['completed', 'failed'])
            ->whereNotNull('grade_points')
            ->get();

        $result = $this->computeGpa($enrollments);

        // Group by semester for breakdown
        $semesters = $enrollments->groupBy(fn($e) => $e->teacherCourse->semester_id)
            ->map(function ($semEnrollments, $semesterId) {
                $semResult = $this->computeGpa($semEnrollments);
                $semester = $semEnrollments->first()->teacherCourse->semester;

                return [
                    'semester_id'   => $semesterId,
                    'semester_name' => $semester?->name,
                    'academic_year' => $semester?->academic_year,
                    'gpa'           => $semResult['gpa'],
                    'total_credits' => $semResult['total_credits'],
                    'courses'       => $semResult['courses'],
                ];
            })->values()->toArray();

        return [
            'cgpa'           => $result['gpa'],
            'total_credits'  => $result['total_credits'],
            'total_weighted' => $result['total_weighted'],
            'semesters'      => $semesters,
        ];
    }

    // ── Full Transcript ─────────────────────────────────

    /**
     * Generate a full transcript with per-semester GPA and cumulative CGPA.
     *
     * @return array{student: array, semesters: array, cgpa: float, total_credits: int}
     */
    public function getStudentTranscript(int $studentId): array
    {
        $student = Student::with('user')->findOrFail($studentId);

        $cgpaData = $this->calculateCgpa($studentId);

        return [
            'student' => [
                'id'               => $student->id,
                'name'             => $student->user->name,
                'program'          => $student->program,
                'level'            => $student->level,
                'is_honor_eligible' => $student->is_honor_eligible,
            ],
            'semesters'     => $cgpaData['semesters'],
            'cgpa'          => $cgpaData['cgpa'],
            'total_credits' => $cgpaData['total_credits'],
        ];
    }

    // ── Graduation Percentage ───────────────────────────

    /**
     * Calculate graduation percentage across all 4 academic levels.
     *
     * Graduation % = (Σ total_score for all courses) / (count × 100) × 100
     *
     * @return array{percentage: float, total_marks: float, max_marks: float, levels: array}
     */
    public function calculateGraduationPercentage(int $studentId): array
    {
        $enrollments = StudentCourse::with(['teacherCourse.course', 'teacherCourse.semester'])
            ->where('student_id', $studentId)
            ->whereIn('status', ['completed', 'failed'])
            ->whereNotNull('total_score')
            ->get();

        $totalMarks = $enrollments->sum('total_score');
        $courseCount = $enrollments->count();
        $maxMarks = $courseCount * 100;

        $percentage = $maxMarks > 0 ? round(($totalMarks / $maxMarks) * 100, 2) : 0;

        // Breakdown by student level at time of enrollment
        $student = Student::findOrFail($studentId);
        $levels = [];
        for ($level = 1; $level <= 4; $level++) {
            $levelEnrollments = $enrollments; // In a more complex system, filter by the student's level when they took the course
            // For simplicity, we show the overall data; level mapping can be refined later
        }

        return [
            'percentage'   => $percentage,
            'total_marks'  => round($totalMarks, 2),
            'max_marks'    => $maxMarks,
            'course_count' => $courseCount,
        ];
    }

    // ── Private Helpers ─────────────────────────────────

    /**
     * Compute GPA from a collection of StudentCourse enrollments.
     *
     * @return array{gpa: float, total_credits: int, total_weighted: float, courses: array}
     */
    private function computeGpa($enrollments): array
    {
        $totalCredits = 0;
        $totalWeighted = 0.0;
        $courses = [];

        foreach ($enrollments as $enrollment) {
            $course = $enrollment->teacherCourse->course;
            $creditHours = $course->credit_hours;
            $gradePoints = (float) $enrollment->grade_points;

            $totalCredits += $creditHours;
            $totalWeighted += $creditHours * $gradePoints;

            $courses[] = [
                'course_code'   => $course->code,
                'course_title'  => $course->title,
                'credit_hours'  => $creditHours,
                'total_score'   => $enrollment->total_score,
                'letter_grade'  => $enrollment->letter_grade,
                'grade_points'  => $gradePoints,
                'status'        => $enrollment->status,
            ];
        }

        $gpa = $totalCredits > 0 ? round($totalWeighted / $totalCredits, 2) : 0.00;

        return [
            'gpa'            => $gpa,
            'total_credits'  => $totalCredits,
            'total_weighted' => round($totalWeighted, 2),
            'courses'        => $courses,
        ];
    }
}
