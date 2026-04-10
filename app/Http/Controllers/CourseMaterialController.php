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
        $query = CourseMaterial::with(['course', 'media']);

        // Filter by course
        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        // Search by material name
        if ($request->has('search')) {
            $query->where('material_name', 'like', "%{$request->search}%");
        }

        if ($request->get('per_page') === 'all') {
            $materials = $query->get();
        } else {
            $materials = $query->paginate($request->get('per_page', 15));
        }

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
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'material_name' => 'required|string|max:255',
            'file' => 'required|file|max:51200',
        ]);

        $material = CourseMaterial::create([
            'course_id' => $request->input('course_id'),
            'material_name' => $request->input('material_name'),
        ]);
        
        if ($request->hasFile('file')) {
            $material->addMediaFromRequest('file')->toMediaCollection('materials');
        }

        $material->load(['course', 'media']);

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
        $courseMaterial->load(['course', 'media']);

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
        $request->validate([
            'course_id' => 'sometimes|exists:courses,id',
            'material_name' => 'sometimes|string|max:255',
            'file' => 'sometimes|file|max:51200',
        ]);

        $courseMaterial->update($request->only(['course_id', 'material_name']));

        if ($request->hasFile('file')) {
            // Clear old media and add new one
            $courseMaterial->clearMediaCollection('materials');
            $courseMaterial->addMediaFromRequest('file')->toMediaCollection('materials');
        }

        $courseMaterial->load(['course', 'media']);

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
