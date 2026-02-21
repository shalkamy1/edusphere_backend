<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentCourse;
use App\Models\Semester;
use App\Services\GradingService;
use App\Services\GpaService;
use App\Services\HonorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class GradeController extends Controller
{
    protected GradingService $gradingService;
    protected GpaService $gpaService;
    protected HonorService $honorService;

    public function __construct(
        GradingService $gradingService,
        GpaService $gpaService,
        HonorService $honorService
    ) {
        $this->gradingService = $gradingService;
        $this->gpaService = $gpaService;
        $this->honorService = $honorService;
    }

    // ── Score Entry ─────────────────────────────────────

    /**
     * Enter a single score for a student on a grade component.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_course_id'  => 'required|exists:student_courses,id',
            'grade_component_id' => 'required|exists:grade_components,id',
            'score'              => 'required|numeric|min:0',
            'remarks'            => 'nullable|string|max:1000',
        ]);

        try {
            $grade = $this->gradingService->enterScore(
                $validated['student_course_id'],
                $validated['grade_component_id'],
                $validated['score'],
                $validated['remarks'] ?? null
            );

            return response()->json([
                'success' => true,
                'message' => 'Score entered successfully.',
                'data'    => $grade->load('gradeComponent'),
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Bulk enter scores for multiple students on the same component.
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grade_component_id' => 'required|exists:grade_components,id',
            'scores'             => 'required|array|min:1',
            'scores.*.student_course_id' => 'required|exists:student_courses,id',
            'scores.*.score'             => 'required|numeric|min:0',
            'scores.*.remarks'           => 'nullable|string|max:1000',
        ]);

        try {
            $grades = $this->gradingService->enterBulkScores(
                $validated['grade_component_id'],
                $validated['scores']
            );

            return response()->json([
                'success' => true,
                'message' => $grades->count() . ' score(s) entered successfully.',
                'data'    => $grades->load('gradeComponent'),
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    // ── View Student Grades ─────────────────────────────

    /**
     * Get all component scores for a student enrollment.
     */
    public function showStudentGrades(StudentCourse $studentCourse): JsonResponse
    {
        $studentCourse->load([
            'grades.gradeComponent',
            'teacherCourse.course',
            'teacherCourse.gradeComponents' => fn($q) => $q->where('is_active', true),
            'student.user',
        ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'student_course'  => $studentCourse,
                'total_score'     => $studentCourse->total_score,
                'letter_grade'    => $studentCourse->letter_grade,
                'grade_points'    => $studentCourse->grade_points,
                'status'          => $studentCourse->status,
            ],
        ]);
    }

    // ── Finalize Grades ─────────────────────────────────

    /**
     * Compute total score, letter grade, pass/fail for a student enrollment.
     * Also updates honor eligibility.
     */
    public function finalize(StudentCourse $studentCourse): JsonResponse
    {
        // Validate that grade component weights are valid before finalizing
        $weightValidation = $this->gradingService->validateGradeComponentWeights(
            $studentCourse->teacher_course_id
        );

        if (!$weightValidation['valid']) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot finalize: grade component weights are invalid.',
                'errors'  => $weightValidation['errors'],
            ], 422);
        }

        $result = $this->gradingService->finalizeStudentCourse($studentCourse->id);

        // Update honor eligibility after finalization
        $this->honorService->checkAndUpdateHonorEligibility($result->student_id);

        return response()->json([
            'success' => true,
            'message' => $result->status === 'completed'
                ? 'Student passed the course.'
                : 'Student failed the course.',
            'data'    => [
                'student_course' => $result,
                'total_score'    => $result->total_score,
                'letter_grade'   => $result->letter_grade,
                'grade_points'   => $result->grade_points,
                'status'         => $result->status,
            ],
        ]);
    }

    // ── GPA Endpoints ───────────────────────────────────

    /**
     * Get semester GPA for a student.
     */
    public function semesterGpa(Student $student, Semester $semester): JsonResponse
    {
        $gpaData = $this->gpaService->calculateSemesterGpa($student->id, $semester->id);

        return response()->json([
            'success' => true,
            'data'    => $gpaData,
        ]);
    }

    /**
     * Get cumulative GPA (CGPA) for a student.
     */
    public function cgpa(Student $student): JsonResponse
    {
        $cgpaData = $this->gpaService->calculateCgpa($student->id);

        return response()->json([
            'success' => true,
            'data'    => $cgpaData,
        ]);
    }

    // ── Transcript ──────────────────────────────────────

    /**
     * Get full transcript for a student.
     */
    public function transcript(Student $student): JsonResponse
    {
        $transcript = $this->gpaService->getStudentTranscript($student->id);

        return response()->json([
            'success' => true,
            'data'    => $transcript,
        ]);
    }

    // ── Graduation Percentage ───────────────────────────

    /**
     * Get graduation percentage for a student.
     */
    public function graduationPercentage(Student $student): JsonResponse
    {
        $data = $this->gpaService->calculateGraduationPercentage($student->id);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    // ── Honor Status ────────────────────────────────────

    /**
     * Check honor eligibility for a student.
     */
    public function honorStatus(Student $student): JsonResponse
    {
        $result = $this->honorService->isEligibleForHonor($student->id);

        return response()->json([
            'success' => true,
            'data'    => $result,
        ]);
    }
}
