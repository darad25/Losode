<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test vendor registration.
     */
    public function test_vendor_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'vendor',
                'token'
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
        ]);
    }

    /**
     * Test vendor login.
     */
    public function test_vendor_can_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'vendor',
                'token'
            ]);
    }

    /**
     * Test access to protected route.
     */
    public function test_vendor_can_access_protected_route_with_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => "Bearer $token",
        ])->getJson('/api/vendor/products');

        $response->assertStatus(200);
    }

    /**
     * Test denied access to protected route without token.
     */
    public function test_vendor_cannot_access_protected_route_without_token(): void
    {
        $response = $this->getJson('/api/vendor/products');

        $response->assertStatus(401);
    }
}
