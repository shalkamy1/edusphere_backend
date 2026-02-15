<?php

namespace App\Http\Controllers;

use App\Models\TeacherCourse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TeacherCourseController extends Controller
{
    /**
     * Display a listing of teacher courses.
     */
    public function index(Request $request): JsonResponse
    {
        $query = TeacherCourse::with(['teacher.user', 'course']);

        // Filter by teacher
        if ($request->has('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        // Filter by course
        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        // Filter by session type
        if ($request->has('session_type')) {
            $query->where('session_type', $request->session_type);
        }

        $teacherCourses = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $teacherCourses,
        ]);
    }

    /**
     * Store a newly created teacher course assignment.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'teacher_id' => 'required|exists:faculty_members,id',
            'course_id' => 'required|exists:courses,id',
            'schedule' => 'required|date_format:H:i',
            'capacity' => 'required|integer|min:1',
            'session_type' => 'required|string|in:lecture,lab,tutorial',
        ]);

        $teacherCourse = TeacherCourse::create($validated);
        $teacherCourse->load(['teacher.user', 'course']);

        return response()->json([
            'success' => true,
            'message' => 'Teacher assigned to course successfully',
            'data' => $teacherCourse,
        ], 201);
    }

    /**
     * Display the specified teacher course.
     */
    public function show(TeacherCourse $teacherCourse): JsonResponse
    {
        $teacherCourse->load(['teacher.user', 'course']);

        return response()->json([
            'success' => true,
            'data' => $teacherCourse,
        ]);
    }

    /**
     * Update the specified teacher course.
     */
    public function update(Request $request, TeacherCourse $teacherCourse): JsonResponse
    {
        $validated = $request->validate([
            'schedule' => 'sometimes|date_format:H:i',
            'capacity' => 'sometimes|integer|min:1',
            'session_type' => 'sometimes|string|in:lecture,lab,tutorial',
        ]);

        $teacherCourse->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Teacher course updated successfully',
            'data' => $teacherCourse,
        ]);
    }

    /**
     * Remove the specified teacher course.
     */
    public function destroy(TeacherCourse $teacherCourse): JsonResponse
    {
        $teacherCourse->delete();

        return response()->json([
            'success' => true,
            'message' => 'Teacher course assignment deleted successfully',
        ]);
    }
}
