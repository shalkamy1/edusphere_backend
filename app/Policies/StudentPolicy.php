<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /**
     * Determine whether the user can view any students.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['admin', 'faculty_member', 'student_affair']);
    }

    /**
     * Determine whether the user can view the student.
     */
    public function view(User $user, Student $student): bool
    {
        // Admins, faculty, and student affairs can view any student
        if ($user->hasRole(['admin', 'faculty_member', 'student_affair'])) {
            return true;
        }

        // Students can only view their own profile
        return $user->student?->id === $student->id;
    }

    /**
     * Determine whether the user can create students.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(['admin', 'student_affair']);
    }

    /**
     * Determine whether the user can update the student.
     */
    public function update(User $user, Student $student): bool
    {
        // Admins and student affairs can update any student
        if ($user->hasRole(['admin', 'student_affair'])) {
            return true;
        }

        // Students can update their own profile
        return $user->student?->id === $student->id;
    }

    /**
     * Determine whether the user can delete the student.
     */
    public function delete(User $user, Student $student): bool
    {
        return $user->hasRole(['admin', 'student_affair']);
    }
}
