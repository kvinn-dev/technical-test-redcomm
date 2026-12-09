<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\WarehouseScopeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationAndScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'role:staff'])
            ->post('/api/v1/_test/staff-only', fn () => response()->json(['ok' => true]));

        Route::middleware(['auth:sanctum', 'role:manager'])
            ->post('/api/v1/_test/manager-only', fn () => response()->json(['ok' => true]));
    }

    public function test_role_middleware_allows_authorized_role_and_rejects_others(): void
    {
        $staff = User::create(['name' => 'Staff', 'email' => 'staff@test.local', 'role' => User::ROLE_STAFF, 'password' => 'pw']);
        $auditor = User::create(['name' => 'Auditor', 'email' => 'auditor@test.local', 'role' => User::ROLE_AUDITOR, 'password' => 'pw']);

        $staffToken = $staff->createToken('t')->plainTextToken;
        $auditorToken = $auditor->createToken('t')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$staffToken)
            ->postJson('/api/v1/_test/staff-only')
            ->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$auditorToken)
            ->postJson('/api/v1/_test/staff-only', ['role' => 'staff', 'user_id' => $staff->id])
            ->assertStatus(403);
    }

    public function test_warehouses_endpoint_only_returns_assigned_warehouses(): void
    {
        $w1 = Warehouse::create(['name' => 'Jakarta Central', 'code' => 'JKT-01', 'is_active' => true]);
        $w2 = Warehouse::create(['name' => 'Surabaya Hub', 'code' => 'SBY-01', 'is_active' => true]);

        $user = User::create(['name' => 'Staff', 'email' => 'staff@test.local', 'role' => User::ROLE_STAFF, 'password' => 'pw']);
        $user->warehouses()->attach($w1->id);

        $token = $user->createToken('t')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/warehouses?warehouse_id='.$w2->id);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'JKT-01');
    }

    public function test_categories_endpoint_is_accessible_by_authenticated_user(): void
    {
        Category::create(['name' => 'Electronics']);
        Category::create(['name' => 'Packaging']);

        $user = User::create(['name' => 'Purchasing', 'email' => 'purchasing@test.local', 'role' => User::ROLE_PURCHASING, 'password' => 'pw']);
        $token = $user->createToken('t')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_warehouse_scope_service_enforces_assignment_and_transfer_access(): void
    {
        $w1 = Warehouse::create(['name' => 'Jakarta Central', 'code' => 'JKT-01', 'is_active' => true]);
        $w2 = Warehouse::create(['name' => 'Surabaya Hub', 'code' => 'SBY-01', 'is_active' => true]);
        $w3 = Warehouse::create(['name' => 'Bandung Depot', 'code' => 'BDG-01', 'is_active' => true]);

        $manager = User::create(['name' => 'Manager', 'email' => 'manager@test.local', 'role' => User::ROLE_MANAGER, 'password' => 'pw']);
        $manager->warehouses()->attach([$w1->id, $w2->id]);

        $scope = app(WarehouseScopeService::class);

        $this->assertSame([$w1->id, $w2->id], $scope->assignedWarehouseIds($manager));
        $scope->authorizeTransferWarehouses($manager, $w1->id, $w2->id);

        $this->expectException(AuthorizationException::class);
        $scope->authorizeTransferWarehouses($manager, $w1->id, $w3->id);
    }
}
