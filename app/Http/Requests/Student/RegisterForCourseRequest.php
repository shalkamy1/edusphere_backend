<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class RegisterForCourseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('register', \App\Models\StudentCourse::class);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'teacher_course_id' => 'required|integer|exists:teacher_courses,id',
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'teacher_course_id.required' => 'Please select a course section to register for.',
            'teacher_course_id.exists' => 'The selected course section does not exist.',
        ];
    }
}
