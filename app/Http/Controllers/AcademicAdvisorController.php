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
    public function advise(Request $request, int $student): JsonResponse
    {
        // Allow more execution time for slower local LLM inference
        set_time_limit(300);

        $request->validate([
            'message' => 'nullable|string|max:1000',
        ]);

        $studentId = $student;
        $message = $request->input(
            'message',
            'Please analyze my academic record and recommend the best courses for me to register for next semester. Consider my GPA, completed courses, prerequisites, and academic standing.'
        );

        try {
            $agent = new AcademicAdvisorAgent($studentId);

            $response = $agent->prompt($message);

            // Debug: log the full response to see what Groq returns
            \Illuminate\Support\Facades\Log::info('AI Advisor Response', [
                'text' => $response->text ?? null,
                'content' => $response->content ?? null,
                'class' => get_class($response),
                'response_dump' => json_encode($response),
            ]);

            $recommendation = $response->text ?? $response->content ?? '';

            return response()->json([
                'success' => true,
                'data' => [
                    'student_id' => $studentId,
                    'recommendation' => $recommendation,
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
