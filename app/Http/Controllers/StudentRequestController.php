<?php

namespace App\Http\Controllers;

use App\Models\StudentRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StudentRequestController extends Controller
{
    /**
     * Display a listing of student requests.
     */
    public function index(Request $request): JsonResponse
    {
        $query = StudentRequest::with(['student.user', 'studentAffair.user']);

        // Filter by student
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        // Filter by student affair
        if ($request->has('student_affair_id')) {
            $query->where('student_affair_id', $request->student_affair_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by request type
        if ($request->has('request_type')) {
            $query->where('request_type', $request->request_type);
        }

        if ($request->get('per_page') === 'all') {
            $studentRequests = $query->get();
        } else {
            $studentRequests = $query->paginate($request->get('per_page', 15));
        }

        return response()->json([
            'success' => true,
            'data' => $studentRequests,
        ]);
    }

    /**
     * Store a newly created student request.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'student_affair_id' => 'nullable|exists:student_affairs,id',
            'request_type' => 'required|string|max:255',
            'details' => 'required|string',
            'status' => 'nullable|string|in:pending,approved,rejected,in_progress',
            'comment' => 'nullable|string',
        ]);

        $validated['status'] = $validated['status'] ?? 'pending';

        $studentRequest = StudentRequest::create($validated);
        $studentRequest->load(['student.user', 'studentAffair.user']);

        return response()->json([
            'success' => true,
            'message' => 'Student request created successfully',
            'data' => $studentRequest,
        ], 201);
    }

    /**
     * Display the specified student request.
     */
    public function show(StudentRequest $studentRequest): JsonResponse
    {
        $studentRequest->load(['student.user', 'studentAffair.user']);

        return response()->json([
            'success' => true,
            'data' => $studentRequest,
        ]);
    }

    /**
     * Update the specified student request.
     */
    public function update(Request $request, StudentRequest $studentRequest): JsonResponse
    {
        $validated = $request->validate([
            'student_affair_id' => 'sometimes|exists:student_affairs,id',
            'request_type' => 'sometimes|string|max:255',
            'details' => 'sometimes|string',
            'status' => 'sometimes|string|in:pending,approved,rejected,in_progress',
            'comment' => 'nullable|string',
        ]);

        $studentRequest->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student request updated successfully',
            'data' => $studentRequest,
        ]);
    }

    /**
     * Remove the specified student request.
     */
    public function destroy(StudentRequest $studentRequest): JsonResponse
    {
        $studentRequest->delete();

        return response()->json([
            'success' => true,
            'message' => 'Student request deleted successfully',
        ]);
    }
}
