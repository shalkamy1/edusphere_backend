<?php

namespace App\Http\Controllers;

use App\Models\GradeComponent;
use App\Models\TeacherCourse;
use App\Services\GradingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeComponentController extends Controller
{
    protected GradingService $gradingService;

    public function __construct(GradingService $gradingService)
    {
        $this->gradingService = $gradingService;
    }

    /**
     * List all grade components for a course offering.
     */
    public function index(TeacherCourse $teacherCourse): JsonResponse
    {
        $components = $teacherCourse->gradeComponents()
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $components,
        ]);
    }

    /**
     * Create a new grade component for a course offering.
     */
    public function store(Request $request, TeacherCourse $teacherCourse): JsonResponse
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:100',
            'type'              => 'required|string|in:final_exam,midterm,quiz,assignment,participation,lab_exam,other',
            'max_score'         => 'required|numeric|min:0.01',
            'weight_percentage' => 'required|numeric|min:0.01|max:100',
            'is_active'         => 'sometimes|boolean',
        ]);

        // Validate: lab_exam only for courses with lab
        if ($validated['type'] === 'lab_exam') {
            $course = $teacherCourse->course;
            if (!$course->has_lab) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lab exam component is only allowed for courses with a lab.',
                ], 422);
            }
        }

        // Validate: final_exam weight must be exactly 50%
        if ($validated['type'] === 'final_exam' && abs($validated['weight_percentage'] - 50) > 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'Final exam weight must be exactly 50%.',
            ], 422);
        }

        $validated['teacher_course_id'] = $teacherCourse->id;
        $component = GradeComponent::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Grade component created successfully.',
            'data'    => $component,
        ], 201);
    }

    /**
     * Update an existing grade component.
     */
    public function update(Request $request, GradeComponent $gradeComponent): JsonResponse
    {
        $validated = $request->validate([
            'name'              => 'sometimes|string|max:100',
            'type'              => 'sometimes|string|in:final_exam,midterm,quiz,assignment,participation,lab_exam,other',
            'max_score'         => 'sometimes|numeric|min:0.01',
            'weight_percentage' => 'sometimes|numeric|min:0.01|max:100',
            'is_active'         => 'sometimes|boolean',
        ]);

        // Validate: lab_exam only for courses with lab
        $type = $validated['type'] ?? $gradeComponent->type;
        if ($type === 'lab_exam') {
            $course = $gradeComponent->teacherCourse->course;
            if (!$course->has_lab) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lab exam component is only allowed for courses with a lab.',
                ], 422);
            }
        }

        // Validate: final_exam weight must be exactly 50%
        $weight = $validated['weight_percentage'] ?? $gradeComponent->weight_percentage;
        if ($type === 'final_exam' && abs($weight - 50) > 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'Final exam weight must be exactly 50%.',
            ], 422);
        }

        $gradeComponent->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Grade component updated successfully.',
            'data'    => $gradeComponent->fresh(),
        ]);
    }

    /**
     * Delete a grade component.
     */
    public function destroy(GradeComponent $gradeComponent): JsonResponse
    {
        $gradeComponent->delete();

        return response()->json([
            'success' => true,
            'message' => 'Grade component deleted successfully.',
        ]);
    }

    /**
     * Validate that grade component weights sum to 100% and follow rules.
     */
    public function validateWeights(TeacherCourse $teacherCourse): JsonResponse
    {
        $result = $this->gradingService->validateGradeComponentWeights($teacherCourse->id);

        return response()->json([
            'success' => $result['valid'],
            'data'    => $result,
        ], $result['valid'] ? 200 : 422);
    }
}
