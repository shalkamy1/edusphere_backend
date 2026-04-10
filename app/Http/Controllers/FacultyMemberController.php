<?php

namespace App\Http\Controllers;

use App\Models\FacultyMember;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FacultyMemberController extends Controller
{
    /**
     * Display a listing of faculty members.
     */
    public function index(Request $request): JsonResponse
    {
        $query = FacultyMember::with('user');

        // Filter by department
        if ($request->has('department')) {
            $query->where('department', $request->department);
        }

        // Filter by employment type
        if ($request->has('employment_type')) {
            $query->where('employment_type', $request->employment_type);
        }

        // Search by user name
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($request->get('per_page') === 'all') {
            $facultyMembers = $query->get();
        } else {
            $facultyMembers = $query->paginate($request->get('per_page', 15));
        }

        return response()->json([
            'success' => true,
            'data' => $facultyMembers,
        ]);
    }

    /**
     * Store a newly created faculty member.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id|unique:faculty_members,user_id',
            'department' => 'required|string|max:255',
            'employment_type' => 'required|string|in:full_time,part_time,contract',
        ]);

        $facultyMember = FacultyMember::create($validated);
        $facultyMember->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Faculty member created successfully',
            'data' => $facultyMember,
        ], 201);
    }

    /**
     * Display the specified faculty member.
     */
    public function show(FacultyMember $facultyMember): JsonResponse
    {
        $facultyMember->load(['user', 'courses', 'teacherCourses']);

        return response()->json([
            'success' => true,
            'data' => $facultyMember,
        ]);
    }

    /**
     * Update the specified faculty member.
     */
    public function update(Request $request, FacultyMember $facultyMember): JsonResponse
    {
        $validated = $request->validate([
            'department' => 'sometimes|string|max:255',
            'employment_type' => 'sometimes|string|in:full_time,part_time,contract',
        ]);

        $facultyMember->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Faculty member updated successfully',
            'data' => $facultyMember,
        ]);
    }

    /**
     * Remove the specified faculty member.
     */
    public function destroy(FacultyMember $facultyMember): JsonResponse
    {
        $facultyMember->delete();

        return response()->json([
            'success' => true,
            'message' => 'Faculty member deleted successfully',
        ]);
    }
}
