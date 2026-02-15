<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncPermissionsRequest;
use App\Http\Resources\PermissionResource;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    /**
     * Display the permissions for a role.
     */
    public function index(Role $role): AnonymousResourceCollection
    {
        return PermissionResource::collection($role->permissions);
    }

    /**
     * Sync permissions to a role.
     * 
     * For base roles, default permissions are always preserved.
     */
    public function sync(SyncPermissionsRequest $request, Role $role): JsonResponse
    {
        $requestedPermissions = $request->validated('permissions');

        // Ensure default permissions are always included for base roles
        if (isset(PermissionSeeder::DEFAULT_PERMISSIONS[$role->name])) {
            $defaultPerms = PermissionSeeder::DEFAULT_PERMISSIONS[$role->name];
            $requestedPermissions = array_unique(array_merge($requestedPermissions, $defaultPerms));
        }

        $role->syncPermissions($requestedPermissions);

        return response()->json([
            'message' => 'Permissions synced successfully.',
            'data' => PermissionResource::collection($role->permissions),
        ]);
    }
}
