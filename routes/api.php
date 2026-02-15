<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\FacultyMemberController;
use App\Http\Controllers\StudentAffairController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseMaterialController;
use App\Http\Controllers\StudentCourseController;
use App\Http\Controllers\StudentPhoneController;
use App\Http\Controllers\StudentRequestController;
use App\Http\Controllers\TeacherCourseController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

// Resource Routes
Route::apiResource('users', UserController::class);
Route::apiResource('students', StudentController::class);
Route::apiResource('faculty-members', FacultyMemberController::class);
Route::apiResource('student-affairs', StudentAffairController::class);
Route::apiResource('courses', CourseController::class);
Route::apiResource('course-materials', CourseMaterialController::class);
Route::apiResource('student-courses', StudentCourseController::class);
Route::apiResource('student-phones', StudentPhoneController::class);
Route::apiResource('student-requests', StudentRequestController::class);
Route::apiResource('teacher-courses', TeacherCourseController::class);
