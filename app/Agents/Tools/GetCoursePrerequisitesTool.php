<?php

namespace App\Agents\Tools;

use App\Models\Course;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class GetCoursePrerequisitesTool implements Tool
{
    public function description(): string
    {
        return 'Look up a specific course by its code and get its details and prerequisites. Useful for understanding the prerequisite chain for a particular course.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'course_code' => $schema->string('The course code to look up (e.g., "BA308", "MIS422", "CS203").'),
        ];
    }

    public function handle(Request $request): string
    {
        $courseCode = trim($request['course_code']);

        try {
            $course = Course::with(['prerequisites', 'requiredFor'])
                ->where('code', $courseCode)
                ->orWhere('code', ' ' . $courseCode) // Handle leading space in codes
                ->first();

            if (!$course) {
                return json_encode(['error' => "Course with code '{$courseCode}' not found."]);
            }

            $info = [
                'id' => $course->id,
                'code' => trim($course->code),
                'title' => $course->title,
                'credit_hours' => $course->credit_hours,
                'description' => $course->description,
                'has_lab' => $course->has_lab,
                'prerequisites' => $course->prerequisites->map(fn($p) => [
                    'code' => trim($p->code),
                    'title' => $p->title,
                    'credit_hours' => $p->credit_hours,
                ])->toArray(),
                'required_for' => $course->requiredFor->map(fn($r) => [
                    'code' => trim($r->code),
                    'title' => $r->title,
                ])->toArray(),
            ];

            return json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            return json_encode(['error' => 'Failed to retrieve course info: ' . $e->getMessage()]);
        }
    }
}
