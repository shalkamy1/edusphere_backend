<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\Registration\AlreadyRegisteredException;
use App\Exceptions\Registration\PrerequisiteNotSatisfiedException;
use App\Exceptions\Registration\RegistrationPeriodClosedException;
use App\Exceptions\Registration\ScheduleConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\RegisterForCourseRequest;
use App\Models\Course;
use App\Services\StudentCourseRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseRegistrationController extends Controller
{
    public function __construct(
        private StudentCourseRegistrationService $registrationService
    ) {}

    /**
     * Get all courses the student can register for (with eligibility check).
     */
    public function availableCourses(Request $request): JsonResponse
    {
        $studentId = $request->user()->student->id;

        // Get all courses with prerequisites and teacher schedules
        $courses = Course::with(['prerequisites:id,code,title', 'teacherCourses:id,course_id,schedule,session_type'])
            ->get();

        $availableCourses = $courses->map(function ($course) use ($studentId) {
            $eligibility = $this->registrationService->canRegister($studentId, $course->id);

            return [
                'id' => $course->id,
                'code' => $course->code,
                'title' => $course->title,
                'credit_hours' => $course->credit_hours,
                'description' => $course->description,
                'prerequisites' => $course->prerequisites->map(fn($p) => [
                    'id' => $p->id,
                    'code' => $p->code,
                    'title' => $p->title,
                ]),
                'schedules' => $course->teacherCourses->map(fn($tc) => [
                    'schedule' => $tc->schedule,
                    'session_type' => $tc->session_type,
                ]),
                'can_register' => $eligibility['canRegister'],
                'validation_errors' => $eligibility['errors'],
            ];
        });

        // Optionally filter only eligible courses
        $onlyEligible = $request->boolean('only_eligible', false);
        if ($onlyEligible) {
            $availableCourses = $availableCourses->filter(fn($c) => $c['can_register']);
        }

        return response()->json([
            'success' => true,
            'data' => $availableCourses->values(),
        ]);
    }

    /**
     * Register the authenticated student for a course.
     */
    public function register(RegisterForCourseRequest $request): JsonResponse
    {
        // Get student ID from the authenticated user's student record
        $studentId = $request->user()->student->id;
        $courseId = $request->validated('course_id');

        try {
            $enrollment = $this->registrationService->register($studentId, $courseId);

            return response()->json([
                'success' => true,
                'message' => 'Successfully registered for the course.',
                'data' => [
                    'enrollment_id' => $enrollment->id,
                    'course_id' => $enrollment->course_id,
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
        }
    }

    /**
     * Check if the student can register for a course (pre-validation).
     */
    public function checkEligibility(Request $request): JsonResponse
    {
        $request->validate([
            'course_id' => 'required|integer|exists:courses,id',
        ]);

        $studentId = $request->user()->student->id;
        $courseId = $request->input('course_id');

        $result = $this->registrationService->canRegister($studentId, $courseId);

        return response()->json([
            'eligible' => $result['canRegister'],
            'errors' => $result['errors'],
        ]);
    }
}
