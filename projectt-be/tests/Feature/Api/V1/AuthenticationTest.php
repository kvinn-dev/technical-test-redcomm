<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials_and_receive_bearer_token(): void
    {
        $warehouse = Warehouse::create(['name' => 'Jakarta Central', 'code' => 'JKT-01', 'is_active' => true]);
        $user = User::create([
            'name' => 'Staff User',
            'email' => 'staff@example.test',
            'role' => User::ROLE_STAFF,
            'password' => 'secret123',
        ]);
        $user->warehouses()->attach($warehouse->id);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'staff@example.test',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'staff@example.test')
            ->assertJsonPath('data.user.role', 'staff')
            ->assertJsonCount(1, 'data.user.warehouses')
            ->assertJsonMissing(['password']);

        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::create([
            'name' => 'Staff User',
            'email' => 'staff@example.test',
            'role' => User::ROLE_STAFF,
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'staff@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401);
    }

    public function test_protected_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
        $this->getJson('/api/v1/warehouses')->assertStatus(401);
        $this->getJson('/api/v1/categories')->assertStatus(401);
        $this->postJson('/api/v1/auth/logout')->assertStatus(401);
    }

    public function test_authenticated_user_can_access_me_endpoint(): void
    {
        $user = User::create([
            'name' => 'Auditor User',
            'email' => 'auditor@example.test',
            'role' => User::ROLE_AUDITOR,
            'password' => 'secret123',
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'auditor@example.test')
            ->assertJsonPath('data.user.role', 'auditor');
    }

    public function test_logout_revokes_only_current_token_and_revoked_token_cannot_be_reused(): void
    {
        $user = User::create([
            'name' => 'Manager User',
            'email' => 'manager@example.test',
            'role' => User::ROLE_MANAGER,
            'password' => 'secret123',
        ]);

        $token1 = $user->createToken('device-1')->plainTextToken;
        $token2 = $user->createToken('device-2')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token1)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        // Refresh auth guard state between requests in the same test process.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token1)
            ->getJson('/api/v1/me')
            ->assertStatus(401);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token2)
            ->getJson('/api/v1/me')
            ->assertOk();
    }
}
