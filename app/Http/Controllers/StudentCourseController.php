<?php

namespace App\Http\Controllers;

use App\Models\StudentCourse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class StudentCourseController extends Controller
{
    /**
     * Display a listing of student courses.
     */
    public function index(Request $request): JsonResponse
    {
        $query = StudentCourse::with(['student.user', 'teacherCourse.course', 'teacherCourse.teacher.user', 'teacherCourse.semester']);

        /** @var \App\Models\User $user */
        $user = auth()->user();

        // Enforce faculty-only data isolation: only show enrollments for sections they teach
        if ($user && $user->hasRole('faculty_member')) {
            $user->load('facultyMember');
            if ($user->facultyMember) {
                $facultyId = $user->facultyMember->id;
                $query->whereHas('teacherCourse', function ($q) use ($facultyId) {
                    $q->where('teacher_id', $facultyId);
                });
            }
        }

        // Filter by student
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        // Filter by teacher_course
        if ($request->has('teacher_course_id')) {
            $query->where('teacher_course_id', $request->teacher_course_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by semester (through teacher_course)
        if ($request->has('semester_id')) {
            $query->whereHas('teacherCourse', function ($q) use ($request) {
                $q->where('semester_id', $request->semester_id);
            });
        }

        if ($request->get('per_page') === 'all') {
            $studentCourses = $query->get();
        } else {
            $studentCourses = $query->paginate($request->get('per_page', 15));
        }

        return response()->json([
            'success' => true,
            'data' => $studentCourses,
        ]);
    }

    /**
     * Store a newly created student course enrollment.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'teacher_course_id' => 'required|exists:teacher_courses,id',
            'status' => 'required|string|in:enrolled,completed,dropped,failed',
            'total_score' => 'nullable|numeric|min:0|max:100',
            'letter_grade' => 'nullable|string|max:3',
            'grade_points' => 'nullable|numeric|min:0|max:4',
            'registered_at' => 'nullable|date',
        ]);

        // Check if already enrolled in this section
        $exists = StudentCourse::where('student_id', $validated['student_id'])
                               ->where('teacher_course_id', $validated['teacher_course_id'])
                               ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Student is already enrolled in this section.',
            ], 422);
        }

        $validated['registered_at'] = $validated['registered_at'] ?? now();

        $studentCourse = StudentCourse::create($validated);
        $studentCourse->load(['student.user', 'teacherCourse.course', 'teacherCourse.teacher.user']);

        // Notify the student that they have been enrolled by an admin
        if ($studentCourse->student && $studentCourse->student->user) {
            $courseName = $studentCourse->teacherCourse->course->name ?? 'a new course';
            $courseCode = $studentCourse->teacherCourse->course->code ?? '';
            
            app(\App\Services\NotificationService::class)->send(
                user: $studentCourse->student->user,
                type: 'course_enrolled',
                title: 'Course Enrolled 🎓',
                body: "You have been successfully enrolled in {$courseCode} - {$courseName}.",
                data: [
                    'student_course_id' => $studentCourse->id,
                    'course_name' => $courseName,
                    'course_code' => $courseCode,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Student enrolled in section successfully.',
            'data' => $studentCourse,
        ], 201);
    }

    /**
     * Display the specified student course.
     */
    public function show(StudentCourse $studentCourse): JsonResponse
    {
        $studentCourse->load(['student.user', 'teacherCourse.course', 'teacherCourse.teacher.user', 'teacherCourse.semester']);

        return response()->json([
            'success' => true,
            'data' => $studentCourse,
        ]);
    }

    /**
     * Update the specified student course.
     */
    public function update(Request $request, StudentCourse $studentCourse): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'sometimes|string|in:enrolled,completed,dropped,failed',
            'total_score' => 'nullable|numeric|min:0|max:100',
            'letter_grade' => 'nullable|string|max:3',
            'grade_points' => 'nullable|numeric|min:0|max:4',
        ]);

        $studentCourse->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student course updated successfully.',
            'data' => $studentCourse,
        ]);
    }

    /**
     * Remove the specified student course.
     */
    public function destroy(StudentCourse $studentCourse): JsonResponse
    {
        $studentCourse->delete();

        return response()->json([
            'success' => true,
            'message' => 'Student course enrollment deleted successfully.',
        ]);
    }
}
