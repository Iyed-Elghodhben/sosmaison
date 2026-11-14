<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_particulier_can_register_and_receive_a_token()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Fatma Particulier',
            'email' => 'fatma@test.com',
            'password' => 'secret123',
            'role' => 'particulier',
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.role', 'particulier')
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_artisan_can_register_and_receive_a_token()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Ahmed Plombier',
            'email' => 'ahmed@test.com',
            'password' => 'secret123',
            'role' => 'artisan',
        ]);

        $response->assertCreated()->assertJsonPath('data.user.role', 'artisan');
    }

    public function test_login_with_valid_credentials_returns_token()
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Fatma', 'email' => 'fatma2@test.com', 'password' => 'secret123', 'role' => 'particulier',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'fatma2@test.com',
            'password' => 'secret123',
        ]);

        $response->assertOk()->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_login_with_invalid_credentials_is_rejected()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@test.com',
            'password' => 'wrong',
        ]);

        $response->assertStatus(401)->assertJsonPath('status', 'error');
    }

    public function test_unauthenticated_request_to_protected_route_returns_401_json()
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertStatus(401)->assertJsonPath('status', 'error');
    }

    public function test_me_returns_authenticated_user()
    {
        $actor = $this->registerAndLogin('artisan');

        $response = $this->getJson('/api/v1/auth/me', $actor['headers']);

        $response->assertOk()->assertJsonPath('data.id', $actor['user']['id']);
    }
}
