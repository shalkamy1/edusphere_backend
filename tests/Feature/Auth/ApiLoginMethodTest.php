<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class ApiLoginMethodTest extends TestCase
{
    public function test_api_login_get_returns_helpful_json_error(): void
    {
        $response = $this->getJson('/api/login');

        $response->assertStatus(405)
                 ->assertJson([
                     'message' => 'The GET method is not supported for this route. Please use POST with your credentials (email and password) to login.',
                 ]);
    }

    public function test_api_unauthenticated_request_returns_json_not_redirect(): void
    {
        // This test ensures that the ForceJsonResponse middleware works
        // and prevents redirection to a login page for API requests.
        $response = $this->get('/api/v1/user');

        $response->assertStatus(401)
                 ->assertJson([
                     'message' => 'Unauthenticated. Please provide a valid token.',
                 ]);
    }
}
