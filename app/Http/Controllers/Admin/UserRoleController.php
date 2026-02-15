<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Permission\Models\Role;

class UserRoleController extends Controller
{
    /**
     * Display the roles for a user.
     */
    public function show(User $user): AnonymousResourceCollection
    {
        return RoleResource::collection($user->roles);
    }

    /**
     * Assign a role to a user.
     */
    public function assign(AssignRoleRequest $request, User $user): JsonResponse
    {
        $roleName = $request->validated('role');

        if ($user->hasRole($roleName)) {
            return response()->json([
                'message' => 'User already has this role.',
            ], 422);
        }

        $user->assignRole($roleName);

        return response()->json([
            'message' => 'Role assigned successfully.',
            'data' => RoleResource::collection($user->roles),
        ]);
    }

    /**
     * Revoke a role from a user.
     */
    public function revoke(User $user, Role $role): JsonResponse
    {
        if (!$user->hasRole($role)) {
            return response()->json([
                'message' => 'User does not have this role.',
            ], 422);
        }

        $user->removeRole($role);

        return response()->json([
            'message' => 'Role revoked successfully.',
            'data' => RoleResource::collection($user->roles),
        ]);
    }
}
