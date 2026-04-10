<?php

namespace App\Http\Controllers;

use App\Models\TeacherCourse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TeacherCourseController extends Controller
{
    /**
     * Display a listing of teacher courses (sections).
     */
    public function index(Request $request): JsonResponse
    {
        $query = TeacherCourse::with(['teacher.user', 'course', 'semester']);

        /** @var \App\Models\User $user */
        $user = auth()->user();

        // Enforce faculty-only data isolation
        if ($user && $user->hasRole('faculty_member')) {
            $user->load('facultyMember');
            if ($user->facultyMember) {
                 $query->where('teacher_id', $user->facultyMember->id);
            }
        }

        // Filter by semester
        if ($request->has('semester_id')) {
            $query->where('semester_id', $request->semester_id);
        }

        // Filter by teacher
        if ($request->has('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        // Filter by course
        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        // Filter by course level
        if ($request->has('level')) {
            $query->whereHas('course', function ($q) use ($request) {
                $q->where('level', $request->level);
            });
        }

        // Filter by session type
        if ($request->has('session_type')) {
            $query->where('session_type', $request->session_type);
        }

        if ($request->get('per_page') === 'all') {
            $teacherCourses = $query->get();
        } else {
            $teacherCourses = $query->paginate($request->get('per_page', 15));
        }

        return response()->json([
            'success' => true,
            'data' => $teacherCourses,
        ]);
    }

    /**
     * Store a newly created teacher course assignment (section).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'teacher_id' => 'required|exists:faculty_members,id',
            'course_id' => 'required|exists:courses,id',
            'schedule' => 'nullable|date_format:H:i',
            'day' => 'nullable|string|in:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday',
            'capacity' => 'required|integer|min:1',
            'duration' => 'required|integer|min:30|max:360',
            'session_type' => 'required|string|in:lecture,lab,tutorial,seminar',
            'room' => 'nullable|string|max:10',
            'section' => 'nullable|string|max:50',
        ]);

        $teacherCourse = TeacherCourse::create($validated);
        $teacherCourse->load(['teacher.user', 'course', 'semester']);

        return response()->json([
            'success' => true,
            'message' => 'Section created successfully.',
            'data' => $teacherCourse,
        ], 201);
    }

    /**
     * Display the specified section.
     */
    public function show(TeacherCourse $teacherCourse): JsonResponse
    {
        $teacherCourse->load(['teacher.user', 'course', 'semester', 'gradeComponents', 'studentCourses.student.user', 'studentCourses.grades']);

        return response()->json([
            'success' => true,
            'data' => $teacherCourse,
        ]);
    }

    /**
     * Update the specified section.
     */
    public function update(Request $request, TeacherCourse $teacherCourse): JsonResponse
    {
        $validated = $request->validate([
            'semester_id' => 'sometimes|exists:semesters,id',
            'teacher_id' => 'sometimes|exists:faculty_members,id',
            'course_id' => 'sometimes|exists:courses,id',
            'schedule' => 'sometimes|nullable|date_format:H:i',
            'day' => 'sometimes|nullable|string|in:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday',
            'capacity' => 'sometimes|integer|min:1',
            'duration' => 'sometimes|integer|min:30|max:360',
            'session_type' => 'sometimes|string|in:lecture,lab,tutorial,seminar',
            'room' => 'sometimes|nullable|string|max:10',
            'section' => 'sometimes|nullable|string|max:50',
        ]);

        $teacherCourse->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Section updated successfully.',
            'data' => $teacherCourse,
        ]);
    }

    /**
     * Remove the specified section.
     */
    public function destroy(TeacherCourse $teacherCourse): JsonResponse
    {
        $teacherCourse->delete();

        return response()->json([
            'success' => true,
            'message' => 'Section deleted successfully.',
        ]);
    }
}
