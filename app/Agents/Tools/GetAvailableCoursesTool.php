<?php

namespace App\Agents\Tools;

use App\Services\StudentCourseRegistrationService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class GetAvailableCoursesTool implements Tool
{
    public function __construct(
        protected StudentCourseRegistrationService $registrationService,
    ) {}

    public function description(): string
    {
        return 'Get all courses that the student is eligible to register for in the current active semester. This checks prerequisites, schedule conflicts, capacity, and existing enrollments.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'student_id' => $schema->integer('The ID of the student to find available courses for.'),
        ];
    }

    public function handle(Request $request): string
    {
        $studentId = $request['student_id'];

        try {
            $result = $this->registrationService->getAvailableCoursesForStudent($studentId);

            $output = [
                'semester' => $result['semester'] ? [
                    'id' => $result['semester']->id,
                    'name' => $result['semester']->name,
                    'academic_year' => $result['semester']->academic_year,
                ] : null,
                'available_sections_count' => $result['sections']->count(),
                'sections' => $result['sections']->toArray(),
            ];

            return json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            return json_encode(['error' => 'Failed to retrieve available courses: ' . $e->getMessage()]);
        }
    }
}
