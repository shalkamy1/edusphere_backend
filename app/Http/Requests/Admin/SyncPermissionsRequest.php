<?php

namespace App\Http\Requests\Admin;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Http\FormRequest;

class SyncPermissionsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array'],
            'permissions.*' => ['required', 'string', 'exists:permissions,name'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $role = $this->route('role');
            $requestedPermissions = $this->input('permissions', []);
            
            // Ensure default permissions for this role are included
            if (isset(PermissionSeeder::DEFAULT_PERMISSIONS[$role->name])) {
                $defaultPerms = PermissionSeeder::DEFAULT_PERMISSIONS[$role->name];
                $missingDefaults = array_diff($defaultPerms, $requestedPermissions);
                
                if (!empty($missingDefaults)) {
                    $validator->errors()->add(
                        'permissions',
                        'Default permissions cannot be removed from this role: ' . implode(', ', $missingDefaults)
                    );
                }
            }
        });
    }
}
