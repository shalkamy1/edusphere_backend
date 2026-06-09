<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceRequestController extends Controller
{
    /**
     * Display a listing of the authenticated student's requests.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->student) {
            return response()->json(['success' => false, 'message' => 'Student profile not found.'], 403);
        }

        $studentId = $user->student->id;

        $query = StudentRequest::where('student_id', $studentId)
            ->with(['studentAffair.user'])
            ->orderBy('created_at', 'desc');

        if ($request->has('request_type')) {
            $query->where('request_type', $request->request_type);
        }

        $requests = $query->get();

        return response()->json([
            'success' => true,
            'data'    => $requests,
        ]);
    }

    /**
     * Store a newly created student request for the authenticated student.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user || !$user->student) {
            return response()->json(['success' => false, 'message' => 'Student profile not found.'], 403);
        }

        $validated = $request->validate([
            'request_type' => 'required|string|max:255',
            'details'      => 'required|string',
            'attachment'   => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $validated['student_id'] = $user->student->id;
        $validated['status'] = 'pending';

        $studentRequest = StudentRequest::create($validated);
        
        if ($request->hasFile('attachment')) {
            $studentRequest->addMediaFromRequest('attachment')->toMediaCollection('attachments');
        }

        $studentRequest->load('studentAffair.user');

        return response()->json([
            'success' => true,
            'message' => 'Service request submitted successfully.',
            'data'    => $studentRequest,
        ], 201);
    }
}
