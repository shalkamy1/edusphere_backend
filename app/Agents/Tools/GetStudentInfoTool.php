<?php

namespace App\Agents\Tools;

use App\Models\Student;
use App\Services\GpaService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class GetStudentInfoTool implements Tool
{
    public function __construct(
        protected GpaService $gpaService,
    ) {}

    public function description(): string
    {
        return 'Get basic student information including name, program (BA, MIS, MI, DBF), academic level, completed credit hours, honor eligibility, and cumulative GPA (CGPA).';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'student_id' => $schema->integer('The ID of the student to retrieve info for.'),
        ];
    }

    public function handle(Request $request): string
    {
        $studentId = $request['student_id'];

        try {
            $student = Student::with('user')->findOrFail($studentId);
            $cgpaData = $this->gpaService->calculateCgpa($studentId);

            $info = [
                'id' => $student->id,
                'name' => $student->user->name,
                'email' => $student->user->email,
                'program' => $student->program,
                'level' => $student->level,
                'credit_hours_completed' => $student->credit_hours,
                'is_honor_eligible' => $student->is_honor_eligible,
                'cgpa' => $cgpaData['cgpa'],
                'total_credits_earned' => $cgpaData['total_credits'],
            ];

            return json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            return json_encode(['error' => 'Failed to retrieve student info: ' . $e->getMessage()]);
        }
    }
}
