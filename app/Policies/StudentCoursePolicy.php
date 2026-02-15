<?php

namespace App\Policies;

use App\Models\StudentCourse;
use App\Models\User;

class StudentCoursePolicy
{
    /**
     * Determine whether the user can view any student courses.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'faculty_member', 'student_affair']);
    }

    /**
     * Determine whether the user can view the student course.
     */
    public function view(User $user, StudentCourse $studentCourse): bool
    {
        // Admins and staff can view any enrollment
        if ($user->hasRole(['admin', 'faculty_member', 'student_affair'])) {
            return true;
        }

        // Students can only view their own enrollments
        return $user->student?->id === $studentCourse->student_id;
    }

    /**
     * Determine whether the user can register for courses.
     */
    public function register(User $user): bool
    {
        // Only students can register for courses
        return $user->hasRole('student') && $user->student !== null;
    }

    /**
     * Determine whether the user can drop a course.
     */
    public function drop(User $user, StudentCourse $studentCourse): bool
    {
        // Admins and student affairs can drop any enrollment
        if ($user->hasRole(['admin', 'student_affair'])) {
            return true;
        }

        // Students can only drop their own enrollments
        return $user->student?->id === $studentCourse->student_id;
    }

    /**
     * Determine whether the user can update grades (faculty/admin only).
     */
    public function updateGrade(User $user, StudentCourse $studentCourse): bool
    {
        return $user->hasRole(['admin', 'faculty_member']);
    }
}
