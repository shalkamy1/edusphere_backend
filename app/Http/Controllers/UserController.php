<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        // Filter by role
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        // Search by name or email
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->get('per_page') === 'all') {
            $users = $query->with(['student', 'facultyMember', 'studentAffair', 'roles'])->get();
        } else {
            $users = $query->with(['student', 'facultyMember', 'studentAffair', 'roles'])
                         ->paginate($request->get('per_page', 15));
        }

        // Append a top-level 'role' string to each user for frontend compatibility
        $appendRole = function ($user) {
            $user->role = $user->getRoleNames()->first() ?? '';
            return $user;
        };
        if ($request->get('per_page') === 'all') {
            $users = $users->map($appendRole);
        } else {
            $users->getCollection()->transform($appendRole);
        }

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|string|exists:roles,name',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $user->assignRole($validated['role']);

            return $user;
        });

        $user->load('roles');
        $user->role = $user->getRoleNames()->first() ?? '';

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user,
        ], 201);
    }

    /**
     * Display the specified user.
     */
    public function show(User $user): JsonResponse
    {
        $user->load(['student', 'facultyMember', 'studentAffair', 'roles']);
        $user->role = $user->getRoleNames()->first() ?? '';

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => 'sometimes|string|min:8',
            'role' => 'sometimes|string|exists:roles,name',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $updateData = collect($validated)->only(['name', 'email'])->toArray();
            if (isset($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }
            $user->update($updateData);

            if (isset($validated['role'])) {
                $user->syncRoles([$validated['role']]);
            }
        });

        $user->load('roles');
        $user->role = $user->getRoleNames()->first() ?? '';

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user,
        ]);
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully',
        ]);
    }

    /**
     * Upload a profile picture for the authenticated user.
     */
    public function uploadProfilePicture(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        $user = $request->user();
        
        $user->clearMediaCollection('profile_pictures');
        $media = $user->addMediaFromRequest('image')->toMediaCollection('profile_pictures');

        return response()->json([
            'success' => true,
            'message' => 'Profile picture uploaded successfully',
            'url' => $media->getUrl(),
        ]);
    }

    /**
     * Upload a profile picture for a specific user (Admin functionality).
     */
    public function uploadProfilePictureForUser(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        $user->clearMediaCollection('profile_pictures');
        $media = $user->addMediaFromRequest('image')->toMediaCollection('profile_pictures');

        return response()->json([
            'success' => true,
            'message' => 'Profile picture uploaded successfully for user',
            'url' => $media->getUrl(),
        ]);
    }

    /**
     * Serve static media files from local storage through Laravel to apply CORS.
     */
    public function serveMedia($path)
    {
        $fullPath = storage_path('app/public/' . $path);
        
        if (!file_exists($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath);
    }
}
