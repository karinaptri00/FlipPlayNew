<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_media_index_is_accessible_without_token(): void
    {
        $this->getJson('/api/media')->assertOk();
    }

    public function test_protected_routes_return_401_without_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
        $this->getJson('/api/me/media')->assertUnauthorized();
        $this->getJson('/api/studio/media')->assertUnauthorized();
    }

    public function test_public_registration_always_assigns_user_role(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Andi',
            'email' => 'andi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'creator',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'expires_in',
                'user' => ['id', 'name', 'email', 'role'],
            ])
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'andi@example.com',
            'role' => 'user',
        ]);
    }

    public function test_user_can_login_access_me_and_logout_invalidates_token(): void
    {
        $user = new User([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);
        $user->forceFill(['role' => 'user'])->save();

        $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $login = $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
        ])->assertOk();

        $token = $login->json('access_token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'budi@example.com')
            ->assertJsonPath('data.role', 'user');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout')
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/me')
            ->assertUnauthorized();
    }
}
