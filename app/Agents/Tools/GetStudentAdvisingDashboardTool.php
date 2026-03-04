<?php

namespace App\Agents\Tools;

use App\Models\Student;
use App\Services\GpaService;
use App\Services\StudentCourseRegistrationService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

class GetStudentAdvisingDashboardTool implements Tool
{
    public function __construct(
        protected GpaService $gpaService,
        protected StudentCourseRegistrationService $registrationService,
    ) {}

    public function description(): string
    {
        return 'Get a complete advising dashboard for a student, including basic info (level, program), full academic transcript (grades, CGPA), and available courses for registration in the current semester.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'student_id' => $schema->integer('The ID of the student to retrieve the dashboard for.'),
        ];
    }

    public function handle(Request $request): string
    {
        $studentId = $request['student_id'];

        try {
            // 1. Get Basic Student Info
            $student = Student::with('user')->findOrFail($studentId);
            $cgpaData = $this->gpaService->calculateCgpa($studentId);

            $basicInfo = [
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

            // 2. Get Full Transcript
            $transcript = $this->gpaService->getStudentTranscript($studentId);

            // 3. Get Available Courses
            $registrationData = $this->registrationService->getAvailableCoursesForStudent($studentId);
            $availableCourses = [
                'semester' => $registrationData['semester'] ? [
                    'id' => $registrationData['semester']->id,
                    'name' => $registrationData['semester']->name,
                    'academic_year' => $registrationData['semester']->academic_year,
                ] : null,
                'sections' => $registrationData['sections']->toArray(),
            ];

            $dashboard = [
                'student_info' => $basicInfo,
                'transcript' => $transcript,
                'available_courses' => $availableCourses,
            ];

            return json_encode($dashboard, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            return json_encode(['error' => 'Failed to retrieve advising dashboard: ' . $e->getMessage()]);
        }
    }
}
