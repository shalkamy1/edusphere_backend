<?php

namespace App\Services;

use App\Exceptions\Registration\AlreadyRegisteredException;
use App\Exceptions\Registration\CapacityExceededException;
use App\Exceptions\Registration\PrerequisiteNotSatisfiedException;
use App\Exceptions\Registration\RegistrationPeriodClosedException;
use App\Exceptions\Registration\ScheduleConflictException;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentCourse;
use App\Models\TeacherCourse;
use Illuminate\Support\Facades\DB;

class StudentCourseRegistrationService
{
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

            // All validations passed — create enrollment
            return StudentCourse::create([
                'student_id'       => $studentId,
                'teacher_course_id' => $teacherCourseId,
                'status'           => 'enrolled',
                'registered_at'    => now(),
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

    /**
     * Validate that the student is not already registered in this section.
     *
     * @throws AlreadyRegisteredException
     */
    private function validateNotAlreadyRegistered(int $studentId, int $teacherCourseId): void
    {
        $existing = StudentCourse::where('student_id', $studentId)
            ->where('teacher_course_id', $teacherCourseId)
            ->whereIn('status', ['enrolled'])
            ->first();

        if ($existing) {
            throw new AlreadyRegisteredException($existing->status);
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
     * existing enrolled sections in the same semester.
     *
     * @throws ScheduleConflictException
     */
    private function validateNoScheduleConflict(int $studentId, TeacherCourse $targetSection): void
    {
        if (!$targetSection->schedule) {
            return; // No schedule defined, no conflict possible
        }

        // Get all teacher_course_ids the student is enrolled in for the same semester
        $enrolledSections = TeacherCourse::where('semester_id', $targetSection->semester_id)
            ->whereHas('studentCourses', function ($q) use ($studentId) {
                $q->where('student_id', $studentId)
                  ->where('status', 'enrolled');
            })
            ->whereNotNull('schedule')
            ->get();

        foreach ($enrolledSections as $section) {
            if ($section->schedule->format('H:i') === $targetSection->schedule->format('H:i')) {
                throw new ScheduleConflictException(
                    $section->schedule->format('H:i'),
                    $section->course_id
                );
            }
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

        return [
            'canRegister' => empty($errors),
            'errors' => $errors,
        ];
    }
}
