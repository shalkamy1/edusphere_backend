<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): \Illuminate\Http\JsonResponse
    {
        $request->authenticate();

        $user = $request->user();
        $token = $user->createToken('auth_token')->plainTextToken;

        // Load Spatie roles and include primary role in response
        $user->load('roles');
        $roleName = $user->getRoleNames()->first() ?? 'unknown';

        $userData = $user->toArray();
        $userData['role'] = $roleName;

        // Include all permission names for this user (via their role)
        // This allows the frontend to dynamically filter the sidebar for custom roles
        $userData['permissions'] = $user->getAllPermissions()->pluck('name')->values()->toArray();

        if ($roleName === 'faculty_member') {
            $user->load('facultyMember');
            if ($user->facultyMember) {
                $userData['faculty_id'] = $user->facultyMember->id;
            }
        } elseif ($roleName === 'student') {
            $user->load('student');
            if ($user->student) {
                $userData['student_id'] = $user->student->id;
                $userData['student_code'] = $user->student->code;
            }
        }

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $userData,
        ]);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): \Illuminate\Http\Response
    {
        $user = $request->user();
        
        if ($user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->noContent();
    }
}
