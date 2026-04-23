<?php

namespace App\Agents\Tools;

use App\Services\GpaService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class GetStudentTranscriptTool implements Tool
{
    public function __construct(
        protected GpaService $gpaService,
    ) {}
s
    public function description(): string
    {
        return 'Get the full academic transcript for a student, including all semesters, courses taken, grades, credit hours, semester GPA, and cumulative CGPA.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'student_id' => $schema->integer('The ID of the student to retrieve transcript for.'),
        ];
    }

    public function handle(Request $request): string
    {
        $studentId = $request['student_id'];

        try {
            $transcript = $this->gpaService->getStudentTranscript($studentId);

            return json_encode($transcript, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            return json_encode(['error' => 'Failed to retrieve transcript: ' . $e->getMessage()]);
        }
    }
}
