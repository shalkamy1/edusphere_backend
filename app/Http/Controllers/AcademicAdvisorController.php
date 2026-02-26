<?php

namespace App\Http\Controllers;

use App\Agents\AcademicAdvisorAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicAdvisorController extends Controller
{
    /**
     * Get AI-powered academic advising recommendations for a student.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function advise(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'message' => 'nullable|string|max:1000',
        ]);

        $studentId = $request->input('student_id');
        $message = $request->input(
            'message',
            'Please analyze my academic record and recommend the best courses for me to register for next semester. Consider my GPA, completed courses, prerequisites, and academic standing.'
        );

        try {
            $agent = new AcademicAdvisorAgent($studentId);

            $response = $agent->prompt($message);

            return response()->json([
                'success' => true,
                'data' => [
                    'student_id' => $studentId,
                    'recommendation' => $response->text,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate academic advice: ' . $e->getMessage(),
            ], 500);
        }
    }
}
