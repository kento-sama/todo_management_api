<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_registers_a_uuid_user_and_issues_rotating_tokens(): void
    {
        $registered = $this->postJson('/api/auth/register', [
            'name' => 'Example User',
            'email' => 'example@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $accessToken = $registered->json('data.access_token');
        $refreshToken = $registered->json('data.refresh_token');
        $this->assertTrue(Str::isUuid($registered->json('data.user.id')));

        $refreshed = $this->postJson('/api/auth/refresh', [
            'refresh_token' => $refreshToken,
        ])->assertOk();

        $this->assertNotSame($accessToken, $refreshed->json('data.access_token'));
        $this->assertNotSame($refreshToken, $refreshed->json('data.refresh_token'));

        $this->postJson('/api/auth/refresh', [
            'refresh_token' => $refreshToken,
        ])->assertUnauthorized();

        $this->withToken($refreshed->json('data.access_token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'example@example.test');
    }

    public function test_logout_revokes_the_access_and_refresh_token_pair(): void
    {
        User::create([
            'name' => 'Example User',
            'email' => 'example@example.test',
            'password' => 'password123',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'example@example.test',
            'password' => 'password123',
        ])->assertOk();

        $this->withToken($login->json('data.access_token'))
            ->postJson('/api/auth/logout')
            ->assertNoContent();

        $this->postJson('/api/auth/refresh', [
            'refresh_token' => $login->json('data.refresh_token'),
        ])->assertUnauthorized();
    }
}
