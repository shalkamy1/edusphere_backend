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
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Student\CourseRegistrationController;
use App\Http\Controllers\GradeComponentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\AcademicAdvisorController;
use App\Http\Controllers\SemesterController;
use Illuminate\Support\Facades\Broadcast;

// Expose Broadcasting Auth for API tokens (Laravel Echo / Flutter)
Broadcast::routes(['middleware' => ['auth:sanctum']]);

use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::post('/register', [RegisteredUserController::class, 'store']);
Route::post('/login', [AuthenticatedSessionController::class, 'store']);
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:sanctum');

// Password Reset
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('guest')
    ->name('password.email');
Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware('guest')
    ->name('password.store');

/*
|--------------------------------------------------------------------------
| API v1 Routes
|--------------------------------------------------------------------------
|
| All API routes are prefixed with /v1 for versioning support.
| This allows future breaking changes to be introduced via /v2.
|
*/

Route::prefix('v1')->group(function () {

    Route::get('media/{path}', [UserController::class, 'serveMedia'])->where('path', '.*');

    /*
    |--------------------------------------------------------------------------
    | Current User Route
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
        return $request->user();
    });

    /*
    |--------------------------------------------------------------------------
    | Resource Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth:sanctum'])->group(function () {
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
        Route::apiResource('semesters', SemesterController::class);
        Route::apiResource('programs', ProgramController::class);

        // ── Student Profile (authenticated user) ─────────────────────────
        Route::get('profile', [ProfileController::class, 'show']);
        Route::patch('profile', [ProfileController::class, 'update']);
        Route::post('profile/change-password', [ProfileController::class, 'changePassword']);
        // Note: profile picture upload is admin-only via /admin/users/{user}/profile-picture

        // Available courses for a specific student (prerequisite + schedule check)
        Route::get('students/{student}/available-courses', [CourseRegistrationController::class, 'availableCoursesForStudent']);

        /*
        |----------------------------------------------------------------------
        | Attendance & QR Code (nested under teacher-courses)
        |----------------------------------------------------------------------
        */
        Route::get('teacher-courses/{teacher_course}/attendance-sessions', [AttendanceController::class, 'getSessions']);
        Route::post('teacher-courses/{teacher_course}/attendance-sessions', [AttendanceController::class, 'generateSession']);
        Route::get('attendance-sessions/{attendance_session}', [AttendanceController::class, 'getSessionDetails']);
        Route::post('attendance/scan', [AttendanceController::class, 'scanQR']);
        Route::post('attendance-sessions/{attendance_session}/refresh', [AttendanceController::class, 'refreshToken']);

        /*
        |----------------------------------------------------------------------
        | Grade Components (nested under teacher-courses)
        |----------------------------------------------------------------------
        */
        Route::get('teacher-courses/{teacher_course}/grade-components', [GradeComponentController::class, 'index']);
        Route::post('teacher-courses/{teacher_course}/grade-components', [GradeComponentController::class, 'store']);
        Route::get('teacher-courses/{teacher_course}/grade-components/validate', [GradeComponentController::class, 'validateWeights']);
        Route::put('grade-components/{grade_component}', [GradeComponentController::class, 'update']);
        Route::delete('grade-components/{grade_component}', [GradeComponentController::class, 'destroy']);

        /*
        |----------------------------------------------------------------------
        | Score Entry & Grading
        |----------------------------------------------------------------------
        */
        Route::post('grades', [GradeController::class, 'store']);
        Route::post('grades/bulk', [GradeController::class, 'bulkStore']);
        Route::get('student-courses/{student_course}/grades', [GradeController::class, 'showStudentGrades']);
        Route::post('student-courses/{student_course}/finalize', [GradeController::class, 'finalize']);
        Route::post('teacher-courses/{teacher_course}/finalize-grades', [GradeController::class, 'finalizeCourse']);

        /*
        |----------------------------------------------------------------------
        | GPA, CGPA, Transcript, Graduation
        |----------------------------------------------------------------------
        */
        Route::get('students/{student}/gpa/{semester}', [GradeController::class, 'semesterGpa']);
        Route::get('students/{student}/cgpa', [GradeController::class, 'cgpa']);
        Route::get('students/{student}/transcript', [GradeController::class, 'transcript']);
        Route::get('students/{student}/curriculum', [\App\Http\Controllers\CurriculumController::class, 'show']);
        Route::get('students/{student}/graduation-percentage', [GradeController::class, 'graduationPercentage']);
        Route::get('students/{student}/honor-status', [GradeController::class, 'honorStatus']);
        Route::get('gpa-overview', [GradeController::class, 'gpaOverview']);

        // Academic Advisor AI
        Route::post('advisor/recommend/{student}', [AcademicAdvisorController::class, 'advise']);

        // Reports
        Route::get('reports/enrollment-trends', [ReportController::class, 'enrollmentTrends']);
        Route::get('reports/academic-performance', [ReportController::class, 'academicPerformance']);

        /*
        |----------------------------------------------------------------------
        | Notification Routes
        |----------------------------------------------------------------------
        | All routes are private — each user sees only their own notifications.
        | Order matters: static routes ('unread-count', 'read-all') must come
        | before dynamic routes ('{id}') to avoid route conflicts.
        */
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::delete('notifications/{id}', [NotificationController::class, 'destroy']);
    });

    /*
    |--------------------------------------------------------------------------
    | Student Registration Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('student')
        ->middleware(['auth:sanctum', 'role:student'])
        ->group(function () {
            // Course Registration
            Route::get('/registration/courses', [CourseRegistrationController::class, 'availableCourses']);
            Route::post('/registration/register', [CourseRegistrationController::class, 'register']);

            // Timetable & Schedule
            Route::get('/schedule', [\App\Http\Controllers\Student\TimetableController::class, 'index']);
            Route::get('/schedule/today', [\App\Http\Controllers\Student\TimetableController::class, 'today']);

            // Service Requests
            Route::get('/requests', [\App\Http\Controllers\Student\ServiceRequestController::class, 'index']);
            Route::post('/requests', [\App\Http\Controllers\Student\ServiceRequestController::class, 'store']);

            // Attendance History
            Route::get('/attendance', [AttendanceController::class, 'getStudentAttendance']);

            // Warnings
            Route::get('/warnings', [\App\Http\Controllers\Student\WarningController::class, 'index']);
        });

    /*
    |--------------------------------------------------------------------------
    | Admin Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'role:admin'])
        ->group(function () {
            // Role Management
            Route::apiResource('roles', RoleController::class);

            // Permission Management
            Route::apiResource('permissions', PermissionController::class);

            // Role-Permission Sync
            Route::get('roles/{role}/permissions', [RolePermissionController::class, 'index']);
            Route::post('roles/{role}/permissions', [RolePermissionController::class, 'sync']);

            // User Role Assignment
            Route::get('users/{user}/roles', [UserRoleController::class, 'show']);
            Route::post('users/{user}/roles', [UserRoleController::class, 'assign']);
            Route::delete('users/{user}/roles/{role}', [UserRoleController::class, 'revoke']);

            // Admin uploading picture for a user
            Route::post('users/{user}/profile-picture', [UserController::class, 'uploadProfilePictureForUser']);

            // Warning Notifications
            Route::post('students/{student}/send-warning', [\App\Http\Controllers\Admin\WarningNotificationController::class, 'send']);
        });
});