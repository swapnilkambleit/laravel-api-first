<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AuthTest extends TestCase
{
   use RefreshDatabase;

    public function test_register_creates_user_and_returns_token(): void
    {
        $res = $this->postJson('/api/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $res->assertCreated()->assertJsonStructure(['user', 'token']);
            $this->assertDatabaseHas('users', ['email' => 'jane@example.com']);
        }

    public function test_login_with_valid_credentials_returns_token(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret123')]);
        $res = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $res->assertOk()->assertJsonStructure(['user', 'token']);
    }

    public function test_login_with_invalid_credentials_fails(): void
    {
    $user = User::factory()->create(['password' => bcrypt('password')]);
        $res = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong',
        ]);

        $res->assertStatus(401)->assertJsonValidationErrors(['email']);
    }

    public function test_logout_revokes_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $res = $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/logout');
        $res->assertNoContent();
        $this->assertEquals(0, $user->tokens()->count());
    }
    
}
