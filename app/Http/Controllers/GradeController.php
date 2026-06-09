<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentCourse;
use App\Models\TeacherCourse;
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
                'data'    => $grades->each(function ($grade) { $grade->load('gradeComponent'); }),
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

    /**
     * Compute totals and pass/fail for all students in a section.
     */
    public function finalizeCourse(TeacherCourse $teacherCourse): JsonResponse
    {
        // Validate that grade component weights are valid before finalizing
        $weightValidation = $this->gradingService->validateGradeComponentWeights($teacherCourse->id);

        if (!$weightValidation['valid']) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot finalize: grade component weights are invalid.',
                'errors'  => $weightValidation['errors'],
            ], 422);
        }

        $studentIdsToUpdate = [];

        \Illuminate\Support\Facades\DB::transaction(function () use ($teacherCourse, &$studentIdsToUpdate) {
            foreach ($teacherCourse->studentCourses as $studentCourse) {
                $result = $this->gradingService->finalizeStudentCourse($studentCourse->id);
                $studentIdsToUpdate[] = $result->student_id;
            }
        });

        // Update honor eligibility after finalization
        foreach (array_unique($studentIdsToUpdate) as $studentId) {
            $this->honorService->checkAndUpdateHonorEligibility($studentId);
        }

        return response()->json([
            'success' => true,
            'message' => 'Course grades for all students finalized successfully.',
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

        // Add total_required_credits so the frontend can display progress accurately.
        // credit_hours on the student record tracks completed/earned credits.
        // Standard graduation requirement is 120 credit hours.
        $cgpaData['earned_credits']         = $student->credit_hours ?? $cgpaData['total_credits'];
        $cgpaData['total_required_credits'] = 120;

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

    // ── GPA Overview ────────────────────────────────────

    /**
     * Get GPA overview for all students.
     */
    public function gpaOverview(): JsonResponse
    {
        $students = Student::with('user', 'program')->get();

        $overview = $students->map(function ($student) {
            $cgpaData = $this->gpaService->calculateCgpa($student->id);
            $honorStatus = $this->honorService->isEligibleForHonor($student->id);
            
            // Determine Academic Standing based on AI Advising Rules
            $standing = 'Good';
            if ($cgpaData['cgpa'] >= 3.5) {
                $standing = 'Excellent';
            } elseif ($cgpaData['cgpa'] >= 3.0) {
                $standing = 'Very Good';
            } elseif ($cgpaData['cgpa'] >= 2.0) {
                $standing = 'Good';
            } else {
                $standing = 'Probation';
            }

            // Apply Honor if eligible (Dean's list equivalent or higher rules)
            if ($honorStatus['eligible'] ?? false) {
                 $standing = "Dean's List";
            }

            // Get Term GPA (from the last known semester if available)
            $termGpa = $cgpaData['cgpa']; // Fallback
            if (!empty($cgpaData['semesters'])) {
                $lastSemester = end($cgpaData['semesters']);
                $termGpa = $lastSemester['gpa'] ?? $cgpaData['cgpa'];
            }

            return [
                'id' => 'GPA-' . current(explode('-', uniqid())), // Mock-like stable ID or frontend mapping
                'student' => $student->user?->name ?? 'Unknown',
                'studentId' => 'STU' . str_pad($student->id, 3, '0', STR_PAD_LEFT),
                'program' => $student->program?->name ?? 'N/A',
                'cumGPA' => $cgpaData['cgpa'],
                'termGPA' => $termGpa,
                'credits' => $student->credit_hours,
                'standing' => $standing,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $overview,
        ]);
    }
}
