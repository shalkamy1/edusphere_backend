<?php

namespace App\Http\Controllers;

use App\Models\StudentAffair;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StudentAffairController extends Controller
{
    /**
     * Display a listing of student affairs.
     */
    public function index(Request $request): JsonResponse
    {
        $query = StudentAffair::with('user');

        // Filter by department
        if ($request->has('department')) {
            $query->where('department', $request->department);
        }

        // Search by user name
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($request->get('per_page') === 'all') {
            $studentAffairs = $query->get();
        } else {
            $studentAffairs = $query->paginate($request->get('per_page', 15));
        }

        return response()->json([
            'success' => true,
            'data' => $studentAffairs,
        ]);
    }

    /**
     * Store a newly created student affair.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id|unique:student_affairs,user_id',
            'department' => 'required|string|max:255',
        ]);

        $studentAffair = StudentAffair::create($validated);
        $studentAffair->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Student affair created successfully',
            'data' => $studentAffair,
        ], 201);
    }

    /**
     * Display the specified student affair.
     */
    public function show(StudentAffair $studentAffair): JsonResponse
    {
        $studentAffair->load(['user', 'studentRequests']);

        return response()->json([
            'success' => true,
            'data' => $studentAffair,
        ]);
    }

    /**
     * Update the specified student affair.
     */
    public function update(Request $request, StudentAffair $studentAffair): JsonResponse
    {
        $validated = $request->validate([
            'department' => 'sometimes|string|max:255',
        ]);

        $studentAffair->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student affair updated successfully',
            'data' => $studentAffair,
        ]);
    }

    /**
     * Remove the specified student affair.
     */
    public function destroy(StudentAffair $studentAffair): JsonResponse
    {
        $studentAffair->delete();

        return response()->json([
            'success' => true,
            'message' => 'Student affair deleted successfully',
        ]);
    }
}
