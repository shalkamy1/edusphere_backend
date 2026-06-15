<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SemesterController extends Controller
{
    /**
     * Display a listing of semesters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Semester::query();

        // Filter by academic year
        if ($request->has('academic_year')) {
            $query->where('academic_year', $request->academic_year);
        }

        // Filter by type (fall, spring, summer)
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter active only
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Search by name
        if ($request->has('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $query->orderBy('start_date', 'desc');

        if ($request->get('per_page') === 'all') {
            $semesters = $query->get();
        } else {
            $semesters = $query->paginate($request->get('per_page', 15));
        }

        return response()->json([
            'success' => true,
            'data' => $semesters,
        ]);
    }

    /**
     * Store a newly created semester.
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->has('type')) {
            $request->merge(['type' => ucfirst(strtolower($request->type))]);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'type' => 'required|in:Fall,Spring,Summer',
                'academic_year' => [
                    'required',
                    'string',
                    'max:20',
                    \Illuminate\Validation\Rule::unique('semesters')->where(function ($query) use ($request) {
                        return $query->where('type', $request->type);
                    })
                ],
                'start_date' => 'required|date',
                'end_date' => 'required|date|after:start_date',
                'registration_start_date' => 'nullable|date',
                'registration_end_date' => 'nullable|date|after:registration_start_date',
                'is_active' => 'nullable|boolean',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Illuminate\Support\Facades\Log::error('Semester Validation Failed', ['req' => $request->all(), 'errors' => $e->errors()]);
            throw $e;
        }

        $validated['is_active'] = $request->boolean('is_active');

        $semester = Semester::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Semester created successfully',
            'data' => $semester,
        ], 201);
    }

    /**
     * Display the specified semester.
     */
    public function show(Semester $semester): JsonResponse
    {
        $semester->load('teacherCourses');

        return response()->json([
            'success' => true,
            'data' => $semester,
        ]);
    }

    /**
     * Update the specified semester.
     */
    public function update(Request $request, Semester $semester): JsonResponse
    {
        if ($request->has('type')) {
            $request->merge(['type' => ucfirst(strtolower($request->type))]);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|in:Fall,Spring,Summer',
            'academic_year' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                \Illuminate\Validation\Rule::unique('semesters')->where(function ($query) use ($request, $semester) {
                    return $query->where('type', $request->input('type', $semester->type));
                })->ignore($semester->id)
            ],
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after:start_date',
            'registration_start_date' => 'nullable|date',
            'registration_end_date' => 'nullable|date|after:registration_start_date',
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $semester->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Semester updated successfully',
            'data' => $semester,
        ]);
    }

    /**
     * Remove the specified semester.
     */
    public function destroy(Semester $semester): JsonResponse
    {
        $semester->delete();

        return response()->json([
            'success' => true,
            'message' => 'Semester deleted successfully',
        ]);
    }
}
