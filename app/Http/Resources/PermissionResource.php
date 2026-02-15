<?php

namespace App\Http\Resources;

use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PermissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'guard_name' => $this->guard_name,
            'is_default' => in_array($this->name, PermissionSeeder::getDefaultPermissionNames()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
