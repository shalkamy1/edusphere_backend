<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\Registration\AlreadyRegisteredException;
use App\Exceptions\Registration\CapacityExceededException;
use App\Exceptions\Registration\PrerequisiteNotSatisfiedException;
use App\Exceptions\Registration\RegistrationPeriodClosedException;
use App\Exceptions\Registration\ScheduleConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\RegisterForCourseRequest;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeacherCourse;
use App\Services\StudentCourseRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseRegistrationController extends Controller
{
    public function __construct(
        private StudentCourseRegistrationService $registrationService
    ) {}

    /**
     * List available course sections for the active semester with eligibility.
     */
    public function availableCourses(Request $request): JsonResponse
    {
        $studentId = $request->user()->student->id;

        $activeSemester = Semester::active()->first();

        if (!$activeSemester) {
            return response()->json([
                'success' => false,
                'message' => 'No active semester found.',
            ], 404);
        }

        // Get all sections offered this semester
        $sections = TeacherCourse::with([
                'course:id,code,title,credit_hours,description',
                'course.prerequisites:id,code,title',
                'teacher.user:id,name',
            ])
            ->where('semester_id', $activeSemester->id)
            ->get();

        $availableSections = $sections->map(function ($section) use ($studentId) {
            $eligibility = $this->registrationService->canRegister($studentId, $section->id);

            return [
                'teacher_course_id' => $section->id,
                'course' => [
                    'id' => $section->course->id,
                    'code' => $section->course->code,
                    'title' => $section->course->title,
                    'credit_hours' => $section->course->credit_hours,
                    'description' => $section->course->description,
                    'prerequisites' => $section->course->prerequisites->map(fn($p) => [
                        'id' => $p->id,
                        'code' => $p->code,
                        'title' => $p->title,
                    ]),
                ],
                'teacher' => $section->teacher?->user ? [
                    'id' => $section->teacher->id,
                    'name' => $section->teacher->user->name,
                ] : null,
                'schedule' => $section->schedule,
                'session_type' => $section->session_type,
                'section' => $section->section,
                'capacity' => $section->capacity,
                'enrolled_count' => $section->enrolledCount(),
                'can_register' => $eligibility['canRegister'],
                'validation_errors' => $eligibility['errors'],
            ];
        });

        // Optionally filter only eligible sections
        $onlyEligible = $request->boolean('only_eligible', false);
        if ($onlyEligible) {
            $availableSections = $availableSections->filter(fn($s) => $s['can_register']);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'semester' => [
                    'id' => $activeSemester->id,
                    'name' => $activeSemester->name,
                ],
                'sections' => $availableSections->values(),
            ],
        ]);
    }

    /**
     * Register the authenticated student in a course section.
     */
    public function register(RegisterForCourseRequest $request): JsonResponse
    {
        $studentId = $request->user()->student->id;
        $teacherCourseId = $request->validated('teacher_course_id');

        try {
            $enrollment = $this->registrationService->register($studentId, $teacherCourseId);

            $enrollment->load('teacherCourse.course', 'teacherCourse.semester');

            return response()->json([
                'success' => true,
                'message' => 'Successfully registered for the course section.',
                'data' => [
                    'enrollment_id' => $enrollment->id,
                    'teacher_course_id' => $enrollment->teacher_course_id,
                    'course_code' => $enrollment->teacherCourse->course->code,
                    'course_title' => $enrollment->teacherCourse->course->title,
                    'semester' => $enrollment->teacherCourse->semester->name,
                    'status' => $enrollment->status,
                    'registered_at' => $enrollment->registered_at,
                ],
            ], 201);

        } catch (RegistrationPeriodClosedException $e) {
            return response()->json([
                'success' => false,
                'error' => 'registration_closed',
                'message' => $e->getMessage(),
            ], 403);

        } catch (AlreadyRegisteredException $e) {
            return response()->json([
                'success' => false,
                'error' => 'already_registered',
                'message' => $e->getMessage(),
            ], 409);

        } catch (PrerequisiteNotSatisfiedException $e) {
            return response()->json([
                'success' => false,
                'error' => 'prerequisites_not_met',
                'message' => $e->getMessage(),
                'missing_prerequisites' => $e->getMissingPrerequisites(),
            ], 422);

        } catch (ScheduleConflictException $e) {
            return response()->json([
                'success' => false,
                'error' => 'schedule_conflict',
                'message' => $e->getMessage(),
            ], 409);

        } catch (CapacityExceededException $e) {
            return response()->json([
                'success' => false,
                'error' => 'capacity_exceeded',
                'message' => $e->getMessage(),
            ], 409);
        }
    }

    /**
     * Check if the student can register for a section (pre-validation).
     */
    public function checkEligibility(Request $request): JsonResponse
    {
        $request->validate([
            'teacher_course_id' => 'required|integer|exists:teacher_courses,id',
        ]);

        $studentId = $request->user()->student->id;
        $teacherCourseId = $request->input('teacher_course_id');

        $result = $this->registrationService->canRegister($studentId, $teacherCourseId);

        return response()->json([
            'eligible' => $result['canRegister'],
            'errors' => $result['errors'],
        ]);
    }

    /**
     * List all course sections a specific student is allowed to register for.
     * Checks prerequisites, schedule conflicts, capacity, and registration period.
     */
    public function availableCoursesForStudent(int $studentId): JsonResponse
    {
        $student = Student::find($studentId);

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found.',
            ], 404);
        }

        $result = $this->registrationService->getAvailableCoursesForStudent($studentId);

        if (!$result['semester']) {
            return response()->json([
                'success' => false,
                'message' => 'No active semester found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'student_id' => $studentId,
                'semester' => [
                    'id' => $result['semester']->id,
                    'name' => $result['semester']->name,
                ],
                'sections' => $result['sections'],
            ],
        ]);
    }
}
