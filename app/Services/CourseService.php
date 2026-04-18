<?php

namespace App\Services;

use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CourseService
{
    /**
     * Get paginated courses with optional filters.
     */
    public function list(array $filters = [], mixed $perPage = 15)
    {
        $query = Course::query();

        // Search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Credit hours filter
        if (!empty($filters['credit_hours'])) {
            $query->where('credit_hours', $filters['credit_hours']);
        }

        if ($perPage === 'all') {
            return $query->with(['prerequisites', 'materials', 'programs', 'programs.program'])->get();
        }

        return $query->with(['prerequisites', 'materials', 'programs', 'programs.program'])->paginate((int) $perPage);
    }

    /**
     * Create a new course with optional prerequisites.
     */
    public function create(array $data): Course
    {
        return DB::transaction(function () use ($data) {
            $course = Course::create([
                'code' => $data['code'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'credit_hours' => $data['credit_hours'],
            ]);

            if (!empty($data['prerequisites'])) {
                $course->prerequisites()->sync($data['prerequisites']);
            }

            if (array_key_exists('programs', $data) && is_array($data['programs'])) {
                $course->programs()->createMany($data['programs']);
            }

            $course->load(['prerequisites', 'programs', 'programs.program']);

            return $course;
        });
    }

    /**
     * Update an existing course.
     */
    public function update(Course $course, array $data): Course
    {
        return DB::transaction(function () use ($course, $data) {
            $course->update(array_filter([
                'code' => $data['code'] ?? null,
                'title' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'credit_hours' => $data['credit_hours'] ?? null,
            ], fn($value) => $value !== null));

            if (array_key_exists('prerequisites', $data)) {
                $course->prerequisites()->sync($data['prerequisites'] ?? []);
            }

            if (array_key_exists('programs', $data) && is_array($data['programs'])) {
                $course->programs()->delete();
                $course->programs()->createMany($data['programs']);
            }

            $course->load(['prerequisites', 'programs', 'programs.program']);

            return $course;
        });
    }

    /**
     * Delete a course.
     */
    public function delete(Course $course): void
    {
        $course->delete();
    }

    /**
     * Get a single course with all relationships.
     */
    public function find(Course $course): Course
    {
        return $course->load(['prerequisites', 'requiredFor', 'materials', 'teachers', 'teacherCourses.semester', 'programs', 'programs.program']);
    }
}
