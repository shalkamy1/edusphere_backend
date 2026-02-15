<?php

namespace App\Http\Controllers;

use App\Models\CourseMaterial;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CourseMaterialController extends Controller
{
    /**
     * Display a listing of course materials.
     */
    public function index(Request $request): JsonResponse
    {
        $query = CourseMaterial::with('course');

        // Filter by course
        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        // Search by material name
        if ($request->has('search')) {
            $query->where('material_name', 'like', "%{$request->search}%");
        }

        $materials = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $materials,
        ]);
    }

    /**
     * Store a newly created course material.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'material_name' => 'required|string|max:255',
        ]);

        $material = CourseMaterial::create($validated);
        $material->load('course');

        return response()->json([
            'success' => true,
            'message' => 'Course material created successfully',
            'data' => $material,
        ], 201);
    }

    /**
     * Display the specified course material.
     */
    public function show(CourseMaterial $courseMaterial): JsonResponse
    {
        $courseMaterial->load('course');

        return response()->json([
            'success' => true,
            'data' => $courseMaterial,
        ]);
    }

    /**
     * Update the specified course material.
     */
    public function update(Request $request, CourseMaterial $courseMaterial): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => 'sometimes|exists:courses,id',
            'material_name' => 'sometimes|string|max:255',
        ]);

        $courseMaterial->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Course material updated successfully',
            'data' => $courseMaterial,
        ]);
    }

    /**
     * Remove the specified course material.
     */
    public function destroy(CourseMaterial $courseMaterial): JsonResponse
    {
        $courseMaterial->delete();

        return response()->json([
            'success' => true,
            'message' => 'Course material deleted successfully',
        ]);
    }
}
