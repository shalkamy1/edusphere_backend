<?php

namespace App\Http\Requests\Course;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Course::class);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'code' => 'required|string|max:20|unique:courses,code',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'credit_hours' => 'required|integer|min:1|max:6',
            'programs' => 'nullable|array',
            'programs.*.program_id' => 'nullable|integer|exists:programs,id',
            'programs.*.level' => 'required|integer|min:1',
            'prerequisites' => 'nullable|array',
            'prerequisites.*' => 'exists:courses,id',
        ];
    }

    /**
     * Get custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'A course with this code already exists.',
            'prerequisites.*.exists' => 'One or more prerequisite courses do not exist.',
        ];
    }
}
