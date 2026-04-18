<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StudentController extends Controller
{
    /**
     * Display a listing of students.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Student::with(['user', 'program']);

        // Filter by program
        if ($request->has('program')) {
            $query->whereHas('program', function ($q) use ($request) {
                $q->where('name', $request->program);
            });
        }

        // Filter by level
        if ($request->has('level')) {
            $query->where('level', $request->level);
        }

        // Search by user name
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($request->get('per_page') === 'all') {
            $students = $query->get();
        } else {
            $students = $query->paginate($request->get('per_page', 15));
        }

        return response()->json([
            'success' => true,
            'data' => $students,
        ]);
    }

    /**
     * Store a newly created student.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id'      => 'required|exists:users,id|unique:students,user_id',
            'credit_hours' => 'required|integer|min:0',
            'program_id'   => 'required_without:program|integer|exists:programs,id',
            'program'      => 'required_without:program_id|string|max:255',
            'level'        => 'required|integer|min:1|max:6',
        ]);

        // Legacy: if program name string is sent, resolve to program_id
        if (isset($validated['program'])) {
            $program = \App\Models\Program::firstOrCreate(['name' => $validated['program']]);
            $validated['program_id'] = $program->id;
            unset($validated['program']);
        }

        $student = Student::create($validated);
        $student->load(['user', 'program']);

        return response()->json([
            'success' => true,
            'message' => 'Student created successfully',
            'data'    => $student,
        ], 201);
    }

    /**
     * Display the specified student.
     */
    public function show(Student $student): JsonResponse
    {
        $student->load(['user', 'phones', 'requests', 'studentCourses.teacherCourse.course']);

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(Request $request, Student $student): JsonResponse
    {
        $validated = $request->validate([
            'credit_hours' => 'sometimes|integer|min:0',
            'program_id'   => 'sometimes|integer|exists:programs,id',
            'program'      => 'sometimes|string|max:255',
            'level'        => 'sometimes|integer|min:1|max:6',
        ]);

        // Legacy: if program name string is sent, resolve to program_id
        if (isset($validated['program'])) {
            $program = \App\Models\Program::firstOrCreate(['name' => $validated['program']]);
            $validated['program_id'] = $program->id;
            unset($validated['program']);
        }

        $student->update($validated);
        $student->load('program');

        return response()->json([
            'success' => true,
            'message' => 'Student updated successfully',
            'data'    => $student,
        ]);
    }

    /**
     * Remove the specified student.
     */
    public function destroy(Student $student): JsonResponse
    {
        $student->delete();

        return response()->json([
            'success' => true,
            'message' => 'Student deleted successfully',
        ]);
    }
}
