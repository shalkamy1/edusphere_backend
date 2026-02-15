<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePermissionRequest;
use App\Http\Requests\Admin\UpdatePermissionRequest;
use App\Http\Resources\PermissionResource;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    /**
     * Display a listing of all permissions.
     */
    public function index(): AnonymousResourceCollection
    {
        $permissions = Permission::all();

        return PermissionResource::collection($permissions);
    }

    /**
     * Store a newly created permission.
     */
    public function store(StorePermissionRequest $request): JsonResponse
    {
        $permission = Permission::create([
            'name' => $request->validated('name'),
            'guard_name' => 'api',
        ]);

        return response()->json([
            'message' => 'Permission created successfully.',
            'data' => new PermissionResource($permission),
        ], 201);
    }

    /**
     * Display the specified permission.
     */
    public function show(Permission $permission): PermissionResource
    {
        return new PermissionResource($permission);
    }

    /**
     * Update the specified permission.
     */
    public function update(UpdatePermissionRequest $request, Permission $permission): JsonResponse
    {
        // Default permissions cannot be renamed
        if (in_array($permission->name, PermissionSeeder::getDefaultPermissionNames())) {
            return response()->json([
                'message' => 'Default permissions cannot be modified.',
            ], 403);
        }

        $permission->update([
            'name' => $request->validated('name'),
        ]);

        return response()->json([
            'message' => 'Permission updated successfully.',
            'data' => new PermissionResource($permission),
        ]);
    }

    /**
     * Remove the specified permission.
     */
    public function destroy(Permission $permission): JsonResponse
    {
        // Default permissions cannot be deleted
        if (in_array($permission->name, PermissionSeeder::getDefaultPermissionNames())) {
            return response()->json([
                'message' => 'Default permissions cannot be deleted.',
            ], 403);
        }

        $permission->delete();

        return response()->json([
            'message' => 'Permission deleted successfully.',
        ]);
    }
}
