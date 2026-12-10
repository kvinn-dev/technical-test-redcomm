<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryOperationsTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $w1;
    private Warehouse $w2;
    private Warehouse $w3;
    private Category $cat1;
    private Category $cat2;
    private Product $p1;
    private Product $p2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->w1 = Warehouse::create(['name' => 'Jakarta Central', 'code' => 'JKT-01', 'is_active' => true]);
        $this->w2 = Warehouse::create(['name' => 'Surabaya Hub', 'code' => 'SBY-01', 'is_active' => true]);
        $this->w3 = Warehouse::create(['name' => 'Bandung Depot', 'code' => 'BDG-01', 'is_active' => true]);

        $this->cat1 = Category::create(['name' => 'Electronics']);
        $this->cat2 = Category::create(['name' => 'Packaging']);

        $this->p1 = Product::create(['sku' => 'ELC-001', 'name' => 'Scanner', 'category_id' => $this->cat1->id, 'unit' => 'pcs', 'reorder_level' => 10, 'is_active' => true]);
        $this->p2 = Product::create(['sku' => 'PKG-001', 'name' => 'Box M', 'category_id' => $this->cat2->id, 'unit' => 'box', 'reorder_level' => 20, 'is_active' => true]);

        Stock::create(['product_id' => $this->p1->id, 'warehouse_id' => $this->w1->id, 'quantity' => 15]);
        Stock::create(['product_id' => $this->p1->id, 'warehouse_id' => $this->w2->id, 'quantity' => 5]);
        Stock::create(['product_id' => $this->p1->id, 'warehouse_id' => $this->w3->id, 'quantity' => 50]);
        Stock::create(['product_id' => $this->p2->id, 'warehouse_id' => $this->w1->id, 'quantity' => 8]);
    }

    private function tokenFor(string $role, array $warehouseIds): string
    {
        $user = User::create([
            'name' => ucfirst($role),
            'email' => $role . '_' . uniqid() . '@test.local',
            'role' => $role,
            'password' => 'password',
        ]);
        $user->warehouses()->attach($warehouseIds);

        return $user->createToken('test')->plainTextToken;
    }

    public function test_staff_can_record_stock_in_and_stock_out(): void
    {
        $token = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/in', [
                'product_id' => $this->p1->id,
                'warehouse_id' => $this->w1->id,
                'quantity' => 10,
                'note' => 'Restock',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.stock.quantity', 25)
            ->assertJsonPath('data.movement.type', 'in');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/out', [
                'product_id' => $this->p1->id,
                'warehouse_id' => $this->w1->id,
                'quantity' => 5,
                'note' => 'Shipment',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.stock.quantity', 20)
            ->assertJsonPath('data.movement.type', 'out');
    }

    public function test_stock_in_rejects_zero_or_negative_quantity_and_unauthorized_warehouse(): void
    {
        $token = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/in', [
                'product_id' => $this->p1->id,
                'warehouse_id' => $this->w1->id,
                'quantity' => 0,
            ])
            ->assertStatus(422);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/in', [
                'product_id' => $this->p1->id,
                'warehouse_id' => $this->w2->id,
                'quantity' => 5,
            ])
            ->assertStatus(403);
    }

    public function test_stock_out_rejects_insufficient_stock_without_modifying_balance(): void
    {
        $token = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/out', [
                'product_id' => $this->p1->id,
                'warehouse_id' => $this->w1->id,
                'quantity' => 999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('stocks', [
            'product_id' => $this->p1->id,
            'warehouse_id' => $this->w1->id,
            'quantity' => 15,
        ]);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_manager_can_transfer_between_assigned_warehouses_with_paired_movements(): void
    {
        $token = $this->tokenFor(User::ROLE_MANAGER, [$this->w1->id, $this->w2->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/transfer', [
                'product_id' => $this->p1->id,
                'source_warehouse_id' => $this->w1->id,
                'destination_warehouse_id' => $this->w2->id,
                'quantity' => 6,
                'note' => 'Rebalance',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.source_stock.quantity', 9)
            ->assertJsonPath('data.destination_stock.quantity', 11);

        $ref = $response->json('data.transfer_reference');
        $this->assertNotEmpty($ref);

        $movements = StockMovement::where('transfer_reference', $ref)->get();
        $this->assertCount(2, $movements);
        $this->assertSame(['in', 'out'], $movements->pluck('type')->sort()->values()->all());
    }

    public function test_transfer_rejects_same_warehouse_unassigned_warehouse_and_insufficient_stock(): void
    {
        $token = $this->tokenFor(User::ROLE_MANAGER, [$this->w1->id, $this->w2->id]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/transfer', [
                'product_id' => $this->p1->id,
                'source_warehouse_id' => $this->w1->id,
                'destination_warehouse_id' => $this->w1->id,
                'quantity' => 2,
            ])
            ->assertStatus(422);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/transfer', [
                'product_id' => $this->p1->id,
                'source_warehouse_id' => $this->w1->id,
                'destination_warehouse_id' => $this->w3->id,
                'quantity' => 2,
            ])
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/stock-movements/transfer', [
                'product_id' => $this->p1->id,
                'source_warehouse_id' => $this->w1->id,
                'destination_warehouse_id' => $this->w2->id,
                'quantity' => 999,
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('stocks', ['product_id' => $this->p1->id, 'warehouse_id' => $this->w1->id, 'quantity' => 15]);
        $this->assertDatabaseHas('stocks', ['product_id' => $this->p1->id, 'warehouse_id' => $this->w2->id, 'quantity' => 5]);
    }

    public function test_role_permissions_are_enforced_across_inventory_endpoints(): void
    {
        $staffToken = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);
        $managerToken = $this->tokenFor(User::ROLE_MANAGER, [$this->w1->id, $this->w2->id]);
        $purchasingToken = $this->tokenFor(User::ROLE_PURCHASING, [$this->w1->id, $this->w2->id]);
        $auditorToken = $this->tokenFor(User::ROLE_AUDITOR, [$this->w1->id]);

        $this->withHeader('Authorization', 'Bearer ' . $staffToken)
            ->postJson('/api/v1/stock-movements/transfer', [
                'product_id' => $this->p1->id,
                'source_warehouse_id' => $this->w1->id,
                'destination_warehouse_id' => $this->w2->id,
                'quantity' => 1,
            ])
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $managerToken)
            ->postJson('/api/v1/stock-movements/in', [
                'product_id' => $this->p1->id,
                'warehouse_id' => $this->w1->id,
                'quantity' => 1,
            ])
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $auditorToken)
            ->postJson('/api/v1/stock-movements/out', [
                'product_id' => $this->p1->id,
                'warehouse_id' => $this->w1->id,
                'quantity' => 1,
            ])
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $purchasingToken)
            ->getJson('/api/v1/low-stock')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $auditorToken)
            ->getJson('/api/v1/products/' . $this->p1->id . '/movements')
            ->assertOk();
    }

    public function test_product_list_supports_filters_pagination_and_enforces_warehouse_scope(): void
    {
        $token = $this->tokenFor(User::ROLE_MANAGER, [$this->w1->id, $this->w2->id]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/products?category_id=' . $this->cat1->id . '&per_page=1&page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(2, 'data.0.stocks');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/products?warehouse_id=' . $this->w3->id)
            ->assertStatus(403);
    }

    public function test_adjust_service_updates_stock_and_records_adjust_movement(): void
    {
        $user = User::create(['name' => 'Admin', 'email' => 'adj@test.local', 'role' => User::ROLE_MANAGER, 'password' => 'pw']);
        $user->warehouses()->attach([$this->w1->id]);

        $service = app(InventoryService::class);
        $res = $service->adjust($user, $this->p1->id, $this->w1->id, 'decrease', 5, 'Cycle count');

        $this->assertSame(10, $res['stock']->quantity);
        $this->assertSame('adjust', $res['movement']->type);

        $this->expectException(ValidationException::class);
        $service->adjust($user, $this->p1->id, $this->w1->id, 'decrease', 999, 'Invalid');
    }

    public function test_movement_history_cannot_be_modified_or_deleted_via_api(): void
    {
        $auditorToken = $this->tokenFor(User::ROLE_AUDITOR, [$this->w1->id]);

        $this->withHeader('Authorization', 'Bearer '.$auditorToken)
            ->putJson('/api/v1/products/'.$this->p1->id.'/movements', ['quantity' => 99])
            ->assertStatus(405);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$auditorToken)
            ->deleteJson('/api/v1/products/'.$this->p1->id.'/movements')
            ->assertStatus(405);
    }
}
