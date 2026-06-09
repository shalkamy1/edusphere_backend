<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\GradeComponent;
use App\Models\Student;
use App\Models\StudentCourse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GradingService
{
    /**
     * Letter grade scale: score range → [letter, points]
     * Based on Egyptian university standard grading.
     */
    public const GRADE_SCALE = [
        ['min' => 93, 'max' => 100, 'letter' => 'A+', 'points' => 4.00],
        ['min' => 89, 'max' => 92,  'letter' => 'A',  'points' => 3.75],
        ['min' => 84, 'max' => 88,  'letter' => 'B+', 'points' => 3.40],
        ['min' => 80, 'max' => 83,  'letter' => 'B',  'points' => 3.00],
        ['min' => 75, 'max' => 79,  'letter' => 'C+', 'points' => 2.60],
        ['min' => 70, 'max' => 74,  'letter' => 'C',  'points' => 2.20],
        ['min' => 65, 'max' => 69,  'letter' => 'D+', 'points' => 1.80],
        ['min' => 60, 'max' => 64,  'letter' => 'D',  'points' => 1.40],
        ['min' => 50, 'max' => 59,  'letter' => 'E',  'points' => 1.00],
        ['min' => 0,  'max' => 49,  'letter' => 'F',  'points' => 0.00],
    ];

    public const PASSING_SCORE = 50;
    public const FINAL_EXAM_MIN_PERCENTAGE = 0.30;

    // ── Score → Letter Grade Mapping ────────────────────

    /**
     * Convert a numeric score (0–100) to letter grade and grade points.
     *
     * @return array{letter: string, points: float}
     */
    public function scoreToLetterGrade(float $score): array
    {
        $score = round($score, 2);

        foreach (self::GRADE_SCALE as $tier) {
            if ($score >= $tier['min'] && $score <= $tier['max']) {
                return [
                    'letter' => $tier['letter'],
                    'points' => $tier['points'],
                ];
            }
        }

        return ['letter' => 'F', 'points' => 0.00];
    }

    // ── Single Score Entry ──────────────────────────────

    /**
     * Enter or update a single score for a student on a specific component.
     *
     * @throws InvalidArgumentException if score exceeds max_score
     */
    public function enterScore(
        int $studentCourseId,
        int $gradeComponentId,
        float $score,
        ?string $remarks = null
    ): Grade {
        $component = GradeComponent::findOrFail($gradeComponentId);
        $studentCourse = StudentCourse::findOrFail($studentCourseId);

        // Validate: score cannot exceed the component's max_score
        if ($score < 0) {
            throw new InvalidArgumentException("Score cannot be negative.");
        }
        if ($score > $component->max_score) {
            throw new InvalidArgumentException(
                "Score ({$score}) exceeds the maximum allowed ({$component->max_score}) for component '{$component->name}'."
            );
        }

        // Validate: component belongs to the same teacher_course as the enrollment
        if ($component->teacher_course_id !== $studentCourse->teacher_course_id) {
            throw new InvalidArgumentException(
                "Grade component does not belong to the same course offering as this enrollment."
            );
        }

        return Grade::updateOrCreate(
            [
                'student_course_id'  => $studentCourseId,
                'grade_component_id' => $gradeComponentId,
            ],
            [
                'score'   => $score,
                'remarks' => $remarks,
            ]
        );
    }

    // ── Bulk Score Entry ────────────────────────────────

    /**
     * Enter scores for multiple students on the same component.
     *
     * @param int   $gradeComponentId
     * @param array $scores Array of ['student_course_id' => int, 'score' => float, 'remarks' => ?string]
     * @return Collection<Grade>
     */
    public function enterBulkScores(int $gradeComponentId, array $scores): Collection
    {
        return DB::transaction(function () use ($gradeComponentId, $scores) {
            $results = collect();

            foreach ($scores as $entry) {
                $grade = $this->enterScore(
                    $entry['student_course_id'],
                    $gradeComponentId,
                    $entry['score'],
                    $entry['remarks'] ?? null
                );
                $results->push($grade);
            }

            return $results;
        });
    }

    // ── Compute Total Score ─────────────────────────────

    /**
     * Compute the weighted total score for a student enrollment.
     *
     * Formula: total = SUM( (score / max_score) * weight_percentage )
     *
     * @return array{total_score: float, letter_grade: string, grade_points: float, passed: bool, final_exam_passed: bool}
     */
    public function computeTotalScore(int $studentCourseId): array
    {
        $studentCourse = StudentCourse::with([
            'grades.gradeComponent',
            'teacherCourse.gradeComponents' => fn($q) => $q->where('is_active', true),
        ])->findOrFail($studentCourseId);

        $activeComponents = $studentCourse->teacherCourse->gradeComponents;
        $grades = $studentCourse->grades;

        $totalScore = 0.0;
        $finalExamPassed = true;

        foreach ($activeComponents as $component) {
            $grade = $grades->firstWhere('grade_component_id', $component->id);

            if (!$grade) {
                // No score entered for this component → treat as 0
                $componentScore = 0;
            } else {
                $componentScore = $grade->score;
            }

            // Weighted contribution: (score / max_score) * weight_percentage
            $weighted = ($componentScore / $component->max_score) * $component->weight_percentage;
            $totalScore += $weighted;

            // Check final exam minimum threshold
            if ($component->type === 'final_exam') {
                $ratio = $componentScore / $component->max_score;
                $finalExamPassed = $ratio >= self::FINAL_EXAM_MIN_PERCENTAGE;
            }
        }

        $totalScore = round($totalScore, 2);
        $gradeInfo = $this->scoreToLetterGrade($totalScore);

        $passed = $totalScore >= self::PASSING_SCORE && $finalExamPassed;

        // If failed due to final exam threshold, override letter grade to F
        if (!$passed && $totalScore >= self::PASSING_SCORE) {
            $gradeInfo = ['letter' => 'F', 'points' => 0.00];
        }

        // Save computed values to student_courses
        $studentCourse->update([
            'total_score'  => $totalScore,
            'letter_grade' => $gradeInfo['letter'],
            'grade_points' => $gradeInfo['points'],
        ]);

        return [
            'total_score'       => $totalScore,
            'letter_grade'      => $gradeInfo['letter'],
            'grade_points'      => $gradeInfo['points'],
            'passed'            => $passed,
            'final_exam_passed' => $finalExamPassed,
        ];
    }

    // ── Finalize Student Course ─────────────────────────

    /**
     * Compute total score, determine pass/fail, and update enrollment status.
     */
    public function finalizeStudentCourse(int $studentCourseId): StudentCourse
    {
        $result = $this->computeTotalScore($studentCourseId);

        $studentCourse = StudentCourse::findOrFail($studentCourseId);
        $studentCourse->update([
            'status' => $result['passed'] ? 'completed' : 'failed',
        ]);

        // Recalculate credit hours and level for the student after every finalization
        $this->updateStudentLevelAndCredits($studentCourse->student_id);

        return $studentCourse->fresh([
            'grades.gradeComponent',
            'teacherCourse.course',
            'student',
        ]);
    }

    /**
     * Recalculate a student's completed credit hours and academic level.
     *
     * Level thresholds (based on completed credit hours):
     *  - Level 1 (Freshman):  0  – 33  hours
     *  - Level 2 (Sophomore): 34 – 70  hours
     *  - Level 3 (Junior):    71 – 106 hours
     *  - Level 4 (Senior):    107+     hours
     */
    public function updateStudentLevelAndCredits(int $studentId): void
    {
        // Sum credit hours of every course the student has PASSED (status = completed)
        $completedCredits = StudentCourse::where('student_id', $studentId)
            ->where('status', 'completed')
            ->join('teacher_courses', 'student_courses.teacher_course_id', '=', 'teacher_courses.id')
            ->join('courses', 'teacher_courses.course_id', '=', 'courses.id')
            ->sum('courses.credit_hours');

        $completedCredits = (int) $completedCredits;

        $level = match (true) {
            $completedCredits >= 107 => 4,
            $completedCredits >= 71  => 3,
            $completedCredits >= 34  => 2,
            default                  => 1,
        };

        Student::where('id', $studentId)->update([
            'credit_hours' => $completedCredits,
            'level'        => $level,
        ]);
    }

    // ── Validate Grade Component Weights ────────────────

    /**
     * Check if the grade components for an offering have valid weight distribution.
     *
     * Rules:
     *  - Sum of weight_percentage for all active components must = 100
     *  - final_exam type must have weight_percentage = 50
     *  - lab_exam type only allowed if course.has_lab = true
     *
     * @return array{valid: bool, total_weight: float, errors: array}
     */
    public function validateGradeComponentWeights(int $teacherCourseId): array
    {
        $components = GradeComponent::where('teacher_course_id', $teacherCourseId)
            ->where('is_active', true)
            ->get();

        $errors = [];
        $totalWeight = $components->sum('weight_percentage');

        // Check total weight
        if (abs($totalWeight - 100) > 0.01) {
            $errors[] = "Total weight is {$totalWeight}%, must equal 100%.";
        }

        // Check final exam weight
        $finalExams = $components->where('type', 'final_exam');
        if ($finalExams->isEmpty()) {
            $errors[] = "A final_exam component is required.";
        } else {
            $finalWeight = $finalExams->sum('weight_percentage');
            if (abs($finalWeight - 50) > 0.01) {
                $errors[] = "Final exam weight is {$finalWeight}%, must equal 50%.";
            }
        }

        // Check lab_exam only allowed for lab courses
        $labExams = $components->where('type', 'lab_exam');
        if ($labExams->isNotEmpty()) {
            $course = \App\Models\TeacherCourse::with('course')
                ->find($teacherCourseId)?->course;

            if ($course && !$course->has_lab) {
                $errors[] = "Lab exam component is not allowed for non-lab courses.";
            }
        }

        return [
            'valid'        => empty($errors),
            'total_weight' => round($totalWeight, 2),
            'errors'       => $errors,
        ];
    }
}
