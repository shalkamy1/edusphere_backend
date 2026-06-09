<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    /**
     * Get the authenticated user's profile including student details.
     * GET /api/v1/profile
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['student.program', 'student.phones', 'roles']);
        $user->role = $user->getRoleNames()->first() ?? '';

        $studentData = null;
        if ($user->student) {
            $studentData = [
                'id'             => $user->student->id,
                'code'           => $user->student->code,
                'level'          => $user->student->level,
                'credit_hours'   => $user->student->credit_hours,
                'program'        => $user->student->program?->name ?? 'N/A',
                'program_id'     => $user->student->program_id,
                'is_honor'       => $user->student->is_honor_eligible,
                'phones'         => $user->student->phones->pluck('phone_number')->toArray(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id'                  => $user->id,
                'name'                => $user->name,
                'email'               => $user->email,
                'role'                => $user->role,
                'profile_picture_url' => $user->profile_picture_url,
                'student'             => $studentData,
            ],
        ]);
    }

    /**
     * Update the authenticated user's name.
     * PATCH /api/v1/profile
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|min:2',
        ]);

        $user = $request->user();
        $user->update(['name' => $validated['name']]);

        // Refresh stored user data
        $user->role = $user->getRoleNames()->first() ?? '';

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => [
                'id'                  => $user->id,
                'name'                => $user->name,
                'email'               => $user->email,
                'role'                => $user->role,
                'profile_picture_url' => $user->profile_picture_url,
            ],
        ]);
    }

    /**
     * Change the authenticated user's password.
     * POST /api/v1/profile/change-password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password'      => 'required|string',
            'new_password'          => 'required|string|min:8|confirmed',
            'new_password_confirmation' => 'required|string',
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully.',
        ]);
    }

    /**
     * Upload a profile picture for the authenticated user.
     * POST /api/v1/profile/picture
     */
    public function uploadPicture(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $user = $request->user();
        $user->clearMediaCollection('profile_pictures');
        $media = $user->addMediaFromRequest('image')->toMediaCollection('profile_pictures');

        // Update stored user cache
        return response()->json([
            'success' => true,
            'message' => 'Profile picture updated successfully.',
            'url'     => $media->getUrl(),
        ]);
    }
}
