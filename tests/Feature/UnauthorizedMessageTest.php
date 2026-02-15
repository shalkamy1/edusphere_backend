<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnauthorizedMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_gets_custom_message(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401)
                 ->assertJson([
                     'message' => 'Unauthenticated. Please provide a valid token.',
                 ]);
    }

    public function test_unauthorized_user_gets_custom_message(): void
    {
        // Create a user without the admin role
        $user = User::factory()->create();
        
        // Try to access an admin-only route
        $response = $this->actingAs($user, 'sanctum')
                         ->getJson('/api/admin/roles');

        $response->assertStatus(403)
                 ->assertJson([
                     'message' => 'Unauthorized. You do not have the required role or permission to access this resource.',
                 ]);
    }
}
