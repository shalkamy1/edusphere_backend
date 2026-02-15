<?php

namespace App\Services;

use App\Exceptions\Registration\AlreadyRegisteredException;
use App\Exceptions\Registration\PrerequisiteNotSatisfiedException;
use App\Exceptions\Registration\RegistrationPeriodClosedException;
use App\Exceptions\Registration\ScheduleConflictException;
use App\Models\Course;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentCourse;
use App\Models\TeacherCourse;
use Illuminate\Support\Facades\DB;

class StudentCourseRegistrationService
{
    /**
     * Register a student for a course.
     *
     * @param int $studentId
     * @param int $courseId
     * @return StudentCourse
     *
     * @throws RegistrationPeriodClosedException
     * @throws AlreadyRegisteredException
     * @throws PrerequisiteNotSatisfiedException
     * @throws ScheduleConflictException
     */
    public function register(int $studentId, int $courseId): StudentCourse
    {
        return DB::transaction(function () use ($studentId, $courseId) {
            // Load models with necessary relationships
            $student = Student::findOrFail($studentId);
            $course = Course::with('prerequisites')->findOrFail($courseId);

            // Run all validations
            $this->validateRegistrationPeriod();
            $this->validateNotAlreadyRegistered($studentId, $courseId);
            $this->validatePrerequisites($studentId, $course);
            $this->validateNoScheduleConflict($studentId, $courseId);

            // All validations passed - create enrollment
            return StudentCourse::create([
                'student_id' => $studentId,
                'course_id' => $courseId,
                'status' => 'enrolled',
                'attendance' => 0,
                'registered_at' => now(),
            ]);
        });
    }

    /**
     * Validate that registration period is currently open.
     *
     * @throws RegistrationPeriodClosedException
     */
    private function validateRegistrationPeriod(): void
    {
        $activeSemester = Semester::active()->first();

        if (!$activeSemester) {
            throw new RegistrationPeriodClosedException(
                null,
                null,
                'No active semester found.'
            );
        }

        if (!$activeSemester->isRegistrationOpen()) {
            throw new RegistrationPeriodClosedException(
                $activeSemester->registration_start_date->format('Y-m-d'),
                $activeSemester->registration_end_date->format('Y-m-d')
            );
        }
    }

    /**
     * Validate that the student is not already registered (enrolled or completed).
     *
     * @param int $studentId
     * @param int $courseId
     * @throws AlreadyRegisteredException
     */
    private function validateNotAlreadyRegistered(int $studentId, int $courseId): void
    {
        $existingEnrollment = StudentCourse::where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->whereIn('status', ['enrolled', 'completed'])
            ->first();

        if ($existingEnrollment) {
            throw new AlreadyRegisteredException($existingEnrollment->status);
        }
    }

    /**
     * Validate that all prerequisites are completed.
     *
     * @param int $studentId
     * @param Course $course
     * @throws PrerequisiteNotSatisfiedException
     */
    private function validatePrerequisites(int $studentId, Course $course): void
    {
        $prerequisites = $course->prerequisites;

        if ($prerequisites->isEmpty()) {
            return; // No prerequisites required
        }

        // Get all completed course IDs for this student
        $completedCourseIds = StudentCourse::where('student_id', $studentId)
            ->where('status', 'completed')
            ->pluck('course_id')
            ->toArray();

        // Find missing prerequisites
        $missingPrerequisites = $prerequisites->filter(function ($prereq) use ($completedCourseIds) {
            return !in_array($prereq->id, $completedCourseIds);
        });

        if ($missingPrerequisites->isNotEmpty()) {
            $missingCodes = $missingPrerequisites->pluck('code')->toArray();
            throw new PrerequisiteNotSatisfiedException($missingCodes);
        }
    }

    /**
     * Validate that there is no schedule conflict with already enrolled courses.
     *
     * @param int $studentId
     * @param int $courseId
     * @throws ScheduleConflictException
     */
    private function validateNoScheduleConflict(int $studentId, int $courseId): void
    {
        // Get the schedule(s) of the course the student wants to register for
        $targetSchedules = TeacherCourse::where('course_id', $courseId)
            ->whereNotNull('schedule')
            ->pluck('schedule')
            ->toArray();

        if (empty($targetSchedules)) {
            return; // No schedule defined, no conflict possible
        }

        // Get all courses the student is currently enrolled in
        $enrolledCourseIds = StudentCourse::where('student_id', $studentId)
            ->where('status', 'enrolled')
            ->pluck('course_id')
            ->toArray();

        if (empty($enrolledCourseIds)) {
            return; // Not enrolled in any courses, no conflict possible
        }

        // Get schedules of enrolled courses
        $conflictingCourse = TeacherCourse::whereIn('course_id', $enrolledCourseIds)
            ->whereIn('schedule', $targetSchedules)
            ->with('course:id,code,title')
            ->first();

        if ($conflictingCourse) {
            throw new ScheduleConflictException(
                $conflictingCourse->schedule,
                $conflictingCourse->course_id
            );
        }
    }

    /**
     * Check if a student can register for a course (without throwing exceptions).
     * Useful for UI validation before actual registration.
     *
     * @param int $studentId
     * @param int $courseId
     * @return array ['canRegister' => bool, 'errors' => array]
     */
    public function canRegister(int $studentId, int $courseId): array
    {
        $errors = [];

        try {
            $this->validateRegistrationPeriod();
        } catch (RegistrationPeriodClosedException $e) {
            $errors[] = $e->getMessage();
        }

        try {
            $this->validateNotAlreadyRegistered($studentId, $courseId);
        } catch (AlreadyRegisteredException $e) {
            $errors[] = $e->getMessage();
        }

        try {
            $course = Course::with('prerequisites')->find($courseId);
            if ($course) {
                $this->validatePrerequisites($studentId, $course);
            }
        } catch (PrerequisiteNotSatisfiedException $e) {
            $errors[] = $e->getMessage();
        }

        try {
            $this->validateNoScheduleConflict($studentId, $courseId);
        } catch (ScheduleConflictException $e) {
            $errors[] = $e->getMessage();
        }

        return [
            'canRegister' => empty($errors),
            'errors' => $errors,
        ];
    }
}
