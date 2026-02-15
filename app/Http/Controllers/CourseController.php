<?php

namespace App\Http\Controllers;

use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Services\CourseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseController extends Controller
{
    public function __construct(
        private CourseService $courseService
    ) {}

    /**
     * Display a listing of courses.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $courses = $this->courseService->list(
            filters: $request->only(['search', 'credit_hours']),
            perPage: $request->integer('per_page', 15)
        );

        return CourseResource::collection($courses);
    }

    /**
     * Store a newly created course.
     */
    public function store(StoreCourseRequest $request): JsonResponse
    {
        $course = $this->courseService->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Course created successfully',
            'data' => CourseResource::make($course),
        ], 201);
    }

    /**
     * Display the specified course.
     */
    public function show(Course $course): CourseResource
    {
        return CourseResource::make($this->courseService->find($course));
    }

    /**
     * Update the specified course.
     */
    public function update(UpdateCourseRequest $request, Course $course): JsonResponse
    {
        $course = $this->courseService->update($course, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Course updated successfully',
            'data' => CourseResource::make($course),
        ]);
    }

    /**
     * Remove the specified course.
     */
    public function destroy(Course $course): JsonResponse
    {
        $this->authorize('delete', $course);
        
        $this->courseService->delete($course);

        return response()->json([
            'success' => true,
            'message' => 'Course deleted successfully',
        ]);
    }
}
