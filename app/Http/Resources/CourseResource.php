<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'credit_hours' => $this->credit_hours,
            'has_lab' => $this->has_lab,
            'exam_duration_override' => $this->exam_duration_override,
            'programs' => $this->whenLoaded('programs', function () {
                return $this->programs->map(fn($p) => [
                    'id'           => $p->id,
                    'program_id'   => $p->program_id,
                    'program_name' => $p->relationLoaded('program') && $p->program ? $p->program->name : null,
                    'level'        => $p->level,
                ]);
            }),
            'prerequisites' => $this->whenLoaded('prerequisites', function () {
                return $this->prerequisites->map(fn($prereq) => [
                    'id' => $prereq->id,
                    'code' => $prereq->code,
                    'title' => $prereq->title,
                ]);
            }),
            'required_for' => $this->whenLoaded('requiredFor', function () {
                return $this->requiredFor->map(fn($course) => [
                    'id' => $course->id,
                    'code' => $course->code,
                    'title' => $course->title,
                ]);
            }),
            'materials' => $this->whenLoaded('materials'),
            'teachers' => $this->whenLoaded('teachers'),
            'students' => $this->whenLoaded('students'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
