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
        $query = StudentCourse::with(['student.user', 'course']);

        // Filter by student
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        // Filter by course
        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $studentCourses = $query->paginate($request->get('per_page', 15));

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
            'course_id' => 'required|exists:courses,id',
            'attendance' => 'nullable|integer|min:0|max:100',
            'status' => 'required|string|in:enrolled,completed,dropped,failed',
            'grade' => 'nullable|numeric|min:0|max:100',
            'registered_at' => 'nullable|date',
        ]);

        // Check if already enrolled
        $exists = StudentCourse::where('student_id', $validated['student_id'])
                               ->where('course_id', $validated['course_id'])
                               ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Student is already enrolled in this course',
            ], 422);
        }

        $validated['registered_at'] = $validated['registered_at'] ?? now();

        $studentCourse = StudentCourse::create($validated);
        $studentCourse->load(['student.user', 'course']);

        return response()->json([
            'success' => true,
            'message' => 'Student enrolled in course successfully',
            'data' => $studentCourse,
        ], 201);
    }

    /**
     * Display the specified student course.
     */
    public function show(StudentCourse $studentCourse): JsonResponse
    {
        $studentCourse->load(['student.user', 'course']);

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
            'attendance' => 'sometimes|integer|min:0|max:100',
            'status' => 'sometimes|string|in:enrolled,completed,dropped,failed',
            'grade' => 'nullable|numeric|min:0|max:100',
        ]);

        $studentCourse->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student course updated successfully',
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
            'message' => 'Student course enrollment deleted successfully',
        ]);
    }
}
