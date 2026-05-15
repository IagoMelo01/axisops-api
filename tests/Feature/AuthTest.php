<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test login endpoint returns token with valid credentials.
     */
    public function test_login_with_valid_credentials_returns_token(): void
    {
        // Arrange: create a user
        $user = User::factory()->create([
            'email' => 'user@example.com',
            // password is "password" by default in factory
        ]);

        // Act: attempt to login
        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        // Assert: we receive a token in the response JSON
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'user',
                     'token',
                 ]);

        $this->assertNotEmpty($response->json('token'));
    }
}
