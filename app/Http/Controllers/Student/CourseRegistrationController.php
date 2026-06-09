<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\Registration\AlreadyRegisteredException;
use App\Exceptions\Registration\CapacityExceededException;
use App\Exceptions\Registration\CreditLimitExceededException;
use App\Exceptions\Registration\PrerequisiteNotSatisfiedException;
use App\Exceptions\Registration\RegistrationPeriodClosedException;
use App\Exceptions\Registration\ScheduleConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\RegisterForCourseRequest;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeacherCourse;
use App\Services\StudentCourseRegistrationService;
use App\Services\GpaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseRegistrationController extends Controller
{
    public function __construct(
        private StudentCourseRegistrationService $registrationService,
        private GpaService $gpaService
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

        // Check registration period once (not per-section)
        $registrationOpen = $activeSemester->isRegistrationOpen();

        // Get all sections offered this semester, filtered by the student's program
        $student = $request->user()->student;
        $studentProgramId = $student->program_id;

        // Calculate CGPA and max credits
        $cgpaData = $this->gpaService->calculateCgpa($student->id);
        $cgpa = $cgpaData['cgpa'] ?? 0;
        $earnedCreditsCount = $cgpaData['total_credits'] ?? 0;
        $maxCredits = ($earnedCreditsCount > 0 && $cgpa < 2.0) ? 12 : 18;

        // Pre-fetch valid course IDs for this student's program (1 query)
        $programCourseIds = \App\Models\CourseProgram::where('program_id', $studentProgramId)
            ->pluck('course_id')->toArray();
        // Add courses that have NO program assignment (general/shared courses)
        $generalCourseIds = \App\Models\Course::whereDoesntHave('programs')
            ->pluck('id')->toArray();
        $validCourseIds = array_unique(array_merge($programCourseIds, $generalCourseIds));

        $sections = TeacherCourse::with([
                'course:id,code,title,credit_hours,description',
                'course.prerequisites:id,code,title',
                'teacher.user:id,name',
            ])
            ->withCount(['studentCourses as enrolled_count' => function ($q) {
                $q->whereIn('status', ['enrolled', 'registered']);
            }])
            ->where('semester_id', $activeSemester->id)
            ->whereIn('course_id', $validCourseIds)
            // Only show sections taught by a Professor in the Add-Drop portal
            // Note: 'teacher' relationship on TeacherCourse is already FacultyMember
            ->whereHas('teacher', function ($q) {
                $q->where('employment_type', 'professor');
            })
            ->get();

        // Pre-fetch: completed course IDs for prerequisite checks (1 query)
        $completedCourseIds = \App\Models\StudentCourse::where('student_id', $studentId)
            ->where('status', 'completed')
            ->join('teacher_courses', 'student_courses.teacher_course_id', '=', 'teacher_courses.id')
            ->pluck('teacher_courses.course_id')
            ->unique()
            ->toArray();

        // Pre-fetch: currently enrolled/completed (passed) course IDs to prevent re-registration.
        // NOTE: 'failed' is intentionally excluded so that students who failed can re-register.
        $enrolledOrCompletedCourseIds = \App\Models\StudentCourse::where('student_id', $studentId)
            ->whereIn('status', ['enrolled', 'completed'])
            ->join('teacher_courses', 'student_courses.teacher_course_id', '=', 'teacher_courses.id')
            ->pluck('teacher_courses.course_id')
            ->unique()
            ->toArray();

        // Pre-fetch: student's current enrolled section schedules (1 query via join)
        $enrolledSectionIds = \App\Models\StudentCourse::where('student_id', $studentId)
            ->where('status', 'enrolled')
            ->pluck('teacher_course_id')
            ->toArray();
        $enrolledSchedule = TeacherCourse::whereIn('id', $enrolledSectionIds)
            ->where('semester_id', $activeSemester->id)
            ->with('course:id,code,title,credit_hours')
            ->get(['id', 'course_id', 'day', 'schedule', 'duration']);

        $currentEnrolledCredits = $enrolledSchedule->sum(fn($section) => $section->course->credit_hours ?? 0);

        $availableSections = $sections->map(function ($section) use (
            $studentId, $registrationOpen, $completedCourseIds,
            $enrolledOrCompletedCourseIds, $enrolledSchedule,
            $maxCredits, $currentEnrolledCredits
        ) {
            $errors = [];

            // 1. Registration period
            if (!$registrationOpen) {
                $errors[] = 'Registration period is closed.';
            }

            // 2. Already enrolled/completed this course
            if (in_array($section->course_id, $enrolledOrCompletedCourseIds)) {
                return null; // Do not even show this course to the student
            }

            // 3. Prerequisites
            if ($section->course->prerequisites->isNotEmpty()) {
                $missing = $section->course->prerequisites->filter(function ($prereq) use ($completedCourseIds) {
                    return !in_array($prereq->id, $completedCourseIds);
                });
                if ($missing->isNotEmpty()) {
                    return null; // Missing prereqs, hide from catalog entirely
                }
            }

            // 4. Capacity
            $enrolledCount = $section->enrolled_count ?? 0;
            if ($enrolledCount >= $section->capacity) {
                $errors[] = 'This section is full.';
            }

            // 5. Schedule conflict (inline check using pre-fetched data)
            if ($section->schedule && $section->day) {
                $targetStart = strtotime($section->schedule->format('H:i'));
                $targetEnd = $targetStart + (($section->duration ?? 50) * 60);

                foreach ($enrolledSchedule as $existing) {
                    if ($existing->day !== $section->day || !$existing->schedule) continue;
                    $exStart = strtotime($existing->schedule->format('H:i'));
                    $exEnd = $exStart + (($existing->duration ?? 50) * 60);
                    if ($targetStart < $exEnd && $exStart < $targetEnd) {
                        $conflictCode = $existing->course->code ?? 'Unknown';
                        $errors[] = "Schedule conflict with {$conflictCode}.";
                        break;
                    }
                }
            }

            // 6. Credit limit
            $attemptedCredits = $currentEnrolledCredits + ($section->course->credit_hours ?? 0);
            if ($attemptedCredits > $maxCredits) {
                $errors[] = "Credit limit exceeded. You can register for up to {$maxCredits} credit hours, but you are attempting to register for {$attemptedCredits} credit hours.";
            }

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
                'room' => $section->room,
                'day' => $section->day,
                'section' => $section->section,
                'capacity' => $section->capacity,
                'enrolled_count' => $enrolledCount,
                'can_register' => empty($errors),
                'validation_errors' => $errors,
            ];
        })->filter()->values();

        // Deduplicate: keep only one section per course (prefer registerable, then most seats)
        $availableSections = $availableSections->groupBy(fn($s) => $s['course']['id'])
            ->map(function ($group) {
                // Prefer the section that can_register, then the one with more available seats
                return $group->sortByDesc(function ($s) {
                    return ($s['can_register'] ? 10000 : 0) + ($s['capacity'] - $s['enrolled_count']);
                })->first();
            })->values();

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

        } catch (CreditLimitExceededException $e) {
            return response()->json([
                'success' => false,
                'error' => 'credit_limit_exceeded',
                'message' => $e->getMessage(),
                'max_credits' => $e->getMaxCredits(),
                'attempted_credits' => $e->getAttemptedCredits(),
            ], 422);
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
