<?php

namespace App\Services;

use App\Exceptions\Registration\AlreadyRegisteredException;
use App\Exceptions\Registration\CapacityExceededException;
use App\Exceptions\Registration\CreditLimitExceededException;
use App\Exceptions\Registration\PrerequisiteNotSatisfiedException;
use App\Exceptions\Registration\RegistrationPeriodClosedException;
use App\Exceptions\Registration\ScheduleConflictException;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentCourse;
use App\Models\TeacherCourse;
use App\Services\GpaService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StudentCourseRegistrationService
{
    protected GpaService $gpaService;

    public function __construct(GpaService $gpaService)
    {
        $this->gpaService = $gpaService;
    }

    /**
     * Register a student in a specific course section (teacher_course).
     *
     * @param int $studentId
     * @param int $teacherCourseId
     * @return StudentCourse
     *
     * @throws RegistrationPeriodClosedException
     * @throws AlreadyRegisteredException
     * @throws PrerequisiteNotSatisfiedException
     * @throws ScheduleConflictException
     * @throws CapacityExceededException
     */
    public function register(int $studentId, int $teacherCourseId): StudentCourse
    {
        return DB::transaction(function () use ($studentId, $teacherCourseId) {
            $student = Student::findOrFail($studentId);
            $teacherCourse = TeacherCourse::with('course.prerequisites', 'semester')
                ->findOrFail($teacherCourseId);

            // Run all validations
            $this->validateRegistrationPeriod($teacherCourse->semester);
            $this->validateNotAlreadyRegistered($studentId, $teacherCourseId);
            $this->validatePrerequisites($studentId, $teacherCourse->course);
            $this->validateCapacity($teacherCourse);
            $this->validateNoScheduleConflict($studentId, $teacherCourse);
            $this->validateCreditLimit($studentId, $teacherCourse->course, $teacherCourse->semester);

            // If the student previously failed this course, delete the old enrollment
            // (and its grades) so the new attempt starts completely fresh.
            $failedEnrollments = StudentCourse::where('student_id', $studentId)
                ->where('status', 'failed')
                ->whereHas('teacherCourse', function ($query) use ($teacherCourse) {
                    $query->where('course_id', $teacherCourse->course_id);
                })
                ->get();

            foreach ($failedEnrollments as $failedEnrollment) {
                // Delete component grades linked to this enrollment
                $failedEnrollment->grades()->delete();
                // Delete the enrollment itself
                $failedEnrollment->delete();
            }

            // All validations passed — create fresh enrollment
            return StudentCourse::create([
                'student_id'        => $studentId,
                'teacher_course_id' => $teacherCourseId,
                'status'            => 'enrolled',
                'registered_at'     => now(),
            ]);
        });
    }

    /**
     * Validate that the section's semester has an open registration period.
     *
     * @throws RegistrationPeriodClosedException
     */
    private function validateRegistrationPeriod(Semester $semester): void
    {
        if (!$semester->is_active) {
            throw new RegistrationPeriodClosedException(
                null,
                null,
                'The semester for this section is not active.'
            );
        }

        if (!$semester->isRegistrationOpen()) {
            throw new RegistrationPeriodClosedException(
                $semester->registration_start_date->format('Y-m-d'),
                $semester->registration_end_date->format('Y-m-d')
            );
        }
    }

    private function validateNotAlreadyRegistered(int $studentId, int $teacherCourseId): void
    {
        $targetSection = TeacherCourse::findOrFail($teacherCourseId);

        // Block only if student is currently enrolled in OR has already completed (passed) the same course.
        // A 'failed' status allows the student to re-register and retake the course.
        $existing = StudentCourse::where('student_id', $studentId)
            ->whereIn('status', ['enrolled', 'completed'])
            ->whereHas('teacherCourse', function ($query) use ($targetSection) {
                $query->where('course_id', $targetSection->course_id);
            })
            ->first();

        if ($existing) {
            $msgStatus = $existing->status === 'completed' ? 'already completed' : 'currently enrolled in';
            throw new AlreadyRegisteredException($existing->status, "You are $msgStatus this course.");
        }
    }

    /**
     * Validate that all prerequisites of the underlying course are completed.
     *
     * @throws PrerequisiteNotSatisfiedException
     */
    private function validatePrerequisites(int $studentId, $course): void
    {
        $prerequisites = $course->prerequisites;

        if ($prerequisites->isEmpty()) {
            return;
        }

        // Get all course_ids the student has completed (via teacherCourse → course_id)
        $completedCourseIds = StudentCourse::where('student_id', $studentId)
            ->where('status', 'completed')
            ->join('teacher_courses', 'student_courses.teacher_course_id', '=', 'teacher_courses.id')
            ->pluck('teacher_courses.course_id')
            ->unique()
            ->toArray();

        $missingPrerequisites = $prerequisites->filter(function ($prereq) use ($completedCourseIds) {
            return !in_array($prereq->id, $completedCourseIds);
        });

        if ($missingPrerequisites->isNotEmpty()) {
            $missingCodes = $missingPrerequisites->pluck('code')->toArray();
            throw new PrerequisiteNotSatisfiedException($missingCodes);
        }
    }

    /**
     * Validate that the section has not reached its capacity.
     *
     * @throws CapacityExceededException
     */
    private function validateCapacity(TeacherCourse $teacherCourse): void
    {
        $enrolledCount = $teacherCourse->enrolledCount();

        if ($enrolledCount >= $teacherCourse->capacity) {
            throw new CapacityExceededException(
                $teacherCourse->capacity,
                $enrolledCount
            );
        }
    }

    /**
     * Validate that the new section doesn't conflict with the student's
     * existing enrolled sections in the same semester (time-overlap on same day).
     *
     * @throws ScheduleConflictException
     */
    private function validateNoScheduleConflict(int $studentId, TeacherCourse $targetSection): void
    {
        if (!$targetSection->schedule || !$targetSection->day) {
            return; // No schedule or day defined, no conflict possible
        }

        // Load course for duration calculation
        $targetSection->loadMissing('course');

        $targetStart = strtotime($targetSection->schedule->format('H:i'));
        $targetEnd   = $targetStart + ($targetSection->getDurationInMinutes() * 60);

        // Get all sections the student is enrolled in for the same semester & same day
        $enrolledSections = TeacherCourse::with('course')
            ->where('semester_id', $targetSection->semester_id)
            ->where('day', $targetSection->day)
            ->whereNotNull('schedule')
            ->whereHas('studentCourses', function ($q) use ($studentId) {
                $q->where('student_id', $studentId)
                  ->where('status', 'enrolled');
            })
            ->get();

        foreach ($enrolledSections as $section) {
            $sectionStart = strtotime($section->schedule->format('H:i'));
            $sectionEnd   = $sectionStart + ($section->getDurationInMinutes() * 60);

            // Overlap check: startA < endB && startB < endA
            if ($targetStart < $sectionEnd && $sectionStart < $targetEnd) {
                $existingRange = $section->schedule->format('H:i') . '–'
                    . date('H:i', $sectionEnd);
                $targetRange   = $targetSection->schedule->format('H:i') . '–'
                    . date('H:i', $targetEnd);

                throw new ScheduleConflictException(
                    $existingRange,
                    $section->course_id,
                    "Schedule conflict on {$targetSection->day}: your session {$existingRange} overlaps with the new session {$targetRange}."
                );
            }
        }
    }

    /**
     * Validate that the student will not exceed their maximum credit limit.
     *
     * @throws CreditLimitExceededException
     */
    private function validateCreditLimit(int $studentId, $course, Semester $semester): void
    {
        $cgpaData = $this->gpaService->calculateCgpa($studentId);
        $cgpa = $cgpaData['cgpa'] ?? 0;
        $earnedCreditsCount = $cgpaData['total_credits'] ?? 0;

        $maxCredits = ($earnedCreditsCount > 0 && $cgpa < 2.0) ? 12 : 18;

        $currentEnrolledCredits = StudentCourse::where('student_id', $studentId)
            ->whereIn('status', ['enrolled', 'registered'])
            ->whereHas('teacherCourse', function ($query) use ($semester) {
                $query->where('semester_id', $semester->id);
            })
            ->join('teacher_courses', 'student_courses.teacher_course_id', '=', 'teacher_courses.id')
            ->join('courses', 'teacher_courses.course_id', '=', 'courses.id')
            ->sum('courses.credit_hours');

        $attemptedCredits = $currentEnrolledCredits + $course->credit_hours;

        if ($attemptedCredits > $maxCredits) {
            throw new CreditLimitExceededException($maxCredits, $attemptedCredits);
        }
    }

    /**
     * Check if a student can register for a section (without throwing exceptions).
     *
     * @param int $studentId
     * @param int $teacherCourseId
     * @return array ['canRegister' => bool, 'errors' => array]
     */
    public function canRegister(int $studentId, int $teacherCourseId): array
    {
        $errors = [];

        $teacherCourse = TeacherCourse::with('course.prerequisites', 'semester')
            ->find($teacherCourseId);

        if (!$teacherCourse) {
            return ['canRegister' => false, 'errors' => ['Section not found.']];
        }

        try {
            $this->validateRegistrationPeriod($teacherCourse->semester);
        } catch (RegistrationPeriodClosedException $e) {
            $errors[] = $e->getMessage();
        }

        try {
            $this->validateNotAlreadyRegistered($studentId, $teacherCourseId);
        } catch (AlreadyRegisteredException $e) {
            $errors[] = $e->getMessage();
        }

        try {
            $this->validatePrerequisites($studentId, $teacherCourse->course);
        } catch (PrerequisiteNotSatisfiedException $e) {
            $errors[] = $e->getMessage();
        }

        try {
            $this->validateCapacity($teacherCourse);
        } catch (CapacityExceededException $e) {
            $errors[] = $e->getMessage();
        }

        try {
            $this->validateNoScheduleConflict($studentId, $teacherCourse);
        } catch (ScheduleConflictException $e) {
            $errors[] = $e->getMessage();
        }

        try {
            $this->validateCreditLimit($studentId, $teacherCourse->course, $teacherCourse->semester);
        } catch (CreditLimitExceededException $e) {
            $errors[] = $e->getMessage();
        }

        return [
            'canRegister' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Get all course sections a student is allowed to register for
     * in the active semester (prerequisites met, no schedule conflict,
     * capacity available, not already enrolled).
     *
     * @param int $studentId
     * @return array{semester: Semester|null, sections: Collection}
     */
    public function getAvailableCoursesForStudent(int $studentId): array
    {
        $activeSemester = Semester::active()->first();

        if (!$activeSemester) {
            return ['semester' => null, 'sections' => collect()];
        }

        // 1. Pre-calculate CGPA and credit limits ONCE
        $cgpaData = $this->gpaService->calculateCgpa($studentId);
        $cgpa = $cgpaData['cgpa'] ?? 0;
        $earnedCreditsCount = $cgpaData['total_credits'] ?? 0;
        $maxCredits = ($earnedCreditsCount > 0 && $cgpa < 2.0) ? 12 : 18;

        // 2. Pre-fetch student's enrolled sections in the current semester ONCE
        $enrolledSections = TeacherCourse::with('course')
            ->where('semester_id', $activeSemester->id)
            ->whereHas('studentCourses', function ($q) use ($studentId) {
                $q->where('student_id', $studentId)
                  ->whereIn('status', ['enrolled', 'registered']);
            })
            ->get();

        $currentEnrolledCredits = $enrolledSections->sum(fn($sec) => $sec->course->credit_hours ?? 0);

        // 3. Pre-fetch ALL completed courses for prerequisite checking ONCE
        $completedCourseIds = StudentCourse::where('student_id', $studentId)
            ->where('status', 'completed')
            ->join('teacher_courses', 'student_courses.teacher_course_id', '=', 'teacher_courses.id')
            ->pluck('teacher_courses.course_id')
            ->unique()
            ->toArray();

        // 4. Pre-fetch ALL courses they are currently enrolled/completed in (to avoid duplicates) ONCE.
        // NOTE: 'failed' is intentionally excluded — students who failed may re-register.
        $alreadyTakenCourseIds = StudentCourse::where('student_id', $studentId)
            ->whereIn('status', ['enrolled', 'registered', 'completed'])
            ->join('teacher_courses', 'student_courses.teacher_course_id', '=', 'teacher_courses.id')
            ->pluck('teacher_courses.course_id')
            ->unique()
            ->toArray();

        // 5. Fetch all sections for the semester WITH eager loaded enrolled_count
        $sections = TeacherCourse::with([
                'course:id,code,title,credit_hours,description',
                'course.prerequisites:id,code,title',
                'teacher.user:id,name',
            ])
            ->withCount(['studentCourses as enrolled_count' => function ($q) {
                $q->where('status', 'enrolled');
            }])
            ->where('semester_id', $activeSemester->id)
            ->get();

        $available = $sections->filter(function ($section) use (
            $maxCredits,
            $currentEnrolledCredits,
            $completedCourseIds,
            $alreadyTakenCourseIds,
            $enrolledSections
        ) {
            // A. Check capacity
            if ($section->enrolledCount() >= $section->capacity) {
                return false;
            }

            // B. Check if already taken or enrolled
            if (in_array($section->course_id, $alreadyTakenCourseIds)) {
                return false;
            }

            // C. Check credit limit
            if (($currentEnrolledCredits + ($section->course->credit_hours ?? 0)) > $maxCredits) {
                return false;
            }

            // D. Check prerequisites
            if ($section->course && $section->course->prerequisites->isNotEmpty()) {
                $missingPrereqs = $section->course->prerequisites->filter(function ($prereq) use ($completedCourseIds) {
                    return !in_array($prereq->id, $completedCourseIds);
                });
                if ($missingPrereqs->isNotEmpty()) {
                    return false;
                }
            }

            // E. Check schedule conflict
            if ($section->schedule && $section->day) {
                $targetStart = strtotime($section->schedule->format('H:i'));
                $targetEnd = $targetStart + ($section->getDurationInMinutes() * 60);

                foreach ($enrolledSections as $enrolledSec) {
                    if ($enrolledSec->day === $section->day && $enrolledSec->schedule) {
                        $sectionStart = strtotime($enrolledSec->schedule->format('H:i'));
                        $sectionEnd = $sectionStart + ($enrolledSec->getDurationInMinutes() * 60);

                        if ($targetStart < $sectionEnd && $sectionStart < $targetEnd) {
                            return false; // conflict
                        }
                    }
                }
            }

            return true;

        })->map(function ($section) {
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
                'capacity' => $section->capacity,
                'enrolled_count' => $section->enrolledCount(),
            ];
        })->values();

        return ['semester' => $activeSemester, 'sections' => $available];
    }
}
