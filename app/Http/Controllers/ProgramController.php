<?php

namespace App\Http\Controllers;

use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProgramController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $programs = Program::withCount('students')->get();
        
        return response()->json([
            'success' => true,
            'data' => $programs,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:programs,name',
        ]);

        $program = Program::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Program created successfully',
            'data' => $program,
        ], 201);
    }

    public function show(Program $program): JsonResponse
    {
        $program->loadCount('students');
        
        return response()->json([
            'success' => true,
            'data' => $program,
        ]);
    }

    public function update(Request $request, Program $program): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:programs,name,' . $program->id,
        ]);

        $program->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Program updated successfully',
            'data' => $program,
        ]);
    }

    public function destroy(Program $program): JsonResponse
    {
        if ($program->students()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete program because it has enrolled students.',
            ], 422);
        }

        $program->delete();

        return response()->json([
            'success' => true,
            'message' => 'Program deleted successfully',
        ]);
    }
}
