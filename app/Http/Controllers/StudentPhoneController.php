<?php

namespace App\Http\Controllers;

use App\Models\StudentPhone;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StudentPhoneController extends Controller
{
    /**
     * Display a listing of student phones.
     */
    public function index(Request $request): JsonResponse
    {
        $query = StudentPhone::with('student.user');

        // Filter by student
        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->get('per_page') === 'all') {
            $phones = $query->get();
        } else {
            $phones = $query->paginate($request->get('per_page', 15));
        }

        return response()->json([
            'success' => true,
            'data' => $phones,
        ]);
    }

    /**
     * Store a newly created student phone.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'phone' => 'required|string|max:20',
        ]);

        $phone = StudentPhone::create($validated);
        $phone->load('student.user');

        return response()->json([
            'success' => true,
            'message' => 'Student phone created successfully',
            'data' => $phone,
        ], 201);
    }

    /**
     * Display the specified student phone.
     */
    public function show(StudentPhone $studentPhone): JsonResponse
    {
        $studentPhone->load('student.user');

        return response()->json([
            'success' => true,
            'data' => $studentPhone,
        ]);
    }

    /**
     * Update the specified student phone.
     */
    public function update(Request $request, StudentPhone $studentPhone): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'sometimes|string|max:20',
        ]);

        $studentPhone->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student phone updated successfully',
            'data' => $studentPhone,
        ]);
    }

    /**
     * Remove the specified student phone.
     */
    public function destroy(StudentPhone $studentPhone): JsonResponse
    {
        $studentPhone->delete();

        return response()->json([
            'success' => true,
            'message' => 'Student phone deleted successfully',
        ]);
    }
}
