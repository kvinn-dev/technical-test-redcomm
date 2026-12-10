<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryCacheService;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class InventoryCachingTest extends TestCase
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

        Cache::flush();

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
            'email' => $role.'_'.uniqid().'@test.local',
            'role' => $role,
            'password' => 'password',
        ]);
        $user->warehouses()->attach($warehouseIds);

        return $user->createToken('test')->plainTextToken;
    }

    public function test_basic_cache_hit_miss_and_filter_key_isolation(): void
    {
        $token = $this->tokenFor(User::ROLE_MANAGER, [$this->w1->id, $this->w2->id]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products?category_id='.$this->cat1->id.'&page=1&per_page=10')
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products?category_id='.$this->cat1->id.'&page=1&per_page=10')
            ->assertOk()
            ->assertHeader('X-Cache', 'HIT');

        // Different per_page must miss
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products?category_id='.$this->cat1->id.'&page=1&per_page=5')
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS');

        // Different category must miss
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products?category_id='.$this->cat2->id.'&page=1&per_page=10')
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS');

        // Different warehouse filter must miss
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products?warehouse_id='.$this->w1->id.'&page=1&per_page=10')
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS');
    }

    public function test_warehouse_scope_isolation_prevents_cross_warehouse_cache_leak(): void
    {
        $tokenW1 = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);
        $tokenW3 = $this->tokenFor(User::ROLE_AUDITOR, [$this->w3->id]);

        $res1 = $this->withHeader('Authorization', 'Bearer '.$tokenW1)
            ->getJson('/api/v1/products')
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS');

        $this->assertSame([$this->w1->id], collect($res1->json('data.0.stocks'))->pluck('warehouse_id')->all());

        $this->app['auth']->forgetGuards();

        $res3 = $this->withHeader('Authorization', 'Bearer '.$tokenW3)
            ->getJson('/api/v1/products')
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS');

        $this->assertSame([$this->w3->id], collect($res3->json('data.0.stocks'))->pluck('warehouse_id')->all());

        // Unauthorized warehouse filter still returns 403
        $this->withHeader('Authorization', 'Bearer '.$tokenW3)
            ->getJson('/api/v1/products?warehouse_id='.$this->w1->id)
            ->assertStatus(403);
    }

    public function test_stock_in_out_transfer_and_adjust_invalidate_only_affected_warehouses(): void
    {
        $staffToken = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);
        $managerToken = $this->tokenFor(User::ROLE_MANAGER, [$this->w1->id, $this->w2->id]);
        $auditorW3Token = $this->tokenFor(User::ROLE_AUDITOR, [$this->w3->id]);

        // Warm caches for W1, W1+W2, and W3
        $this->withHeader('Authorization', 'Bearer '.$staffToken)->getJson('/api/v1/products')->assertHeader('X-Cache', 'MISS');
        $this->withHeader('Authorization', 'Bearer '.$staffToken)->getJson('/api/v1/products')->assertHeader('X-Cache', 'HIT');

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$auditorW3Token)->getJson('/api/v1/products')->assertHeader('X-Cache', 'MISS');
        $this->withHeader('Authorization', 'Bearer '.$auditorW3Token)->getJson('/api/v1/products')->assertHeader('X-Cache', 'HIT');

        // Stock in on W1 invalidates W1, but W3 stays HIT
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$staffToken)
            ->postJson('/api/v1/stock-movements/in', ['product_id' => $this->p1->id, 'warehouse_id' => $this->w1->id, 'quantity' => 5])
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer '.$staffToken)->getJson('/api/v1/products')->assertHeader('X-Cache', 'MISS');
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$auditorW3Token)->getJson('/api/v1/products')->assertHeader('X-Cache', 'HIT');

        // Failed stock out (rollback) must NOT invalidate cache
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$staffToken)->getJson('/api/v1/products')->assertHeader('X-Cache', 'HIT');
        $this->withHeader('Authorization', 'Bearer '.$staffToken)
            ->postJson('/api/v1/stock-movements/out', ['product_id' => $this->p1->id, 'warehouse_id' => $this->w1->id, 'quantity' => 9999])
            ->assertStatus(422);
        $this->withHeader('Authorization', 'Bearer '.$staffToken)->getJson('/api/v1/products')->assertHeader('X-Cache', 'HIT');

        // Transfer W1 -> W2 invalidates both W1 and W2
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$managerToken)->getJson('/api/v1/products?warehouse_id='.$this->w2->id)->assertHeader('X-Cache', 'MISS');
        $this->withHeader('Authorization', 'Bearer '.$managerToken)->getJson('/api/v1/products?warehouse_id='.$this->w2->id)->assertHeader('X-Cache', 'HIT');

        $this->withHeader('Authorization', 'Bearer '.$managerToken)
            ->postJson('/api/v1/stock-movements/transfer', [
                'product_id' => $this->p1->id,
                'source_warehouse_id' => $this->w1->id,
                'destination_warehouse_id' => $this->w2->id,
                'quantity' => 2,
            ])
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer '.$managerToken)->getJson('/api/v1/products?warehouse_id='.$this->w2->id)->assertHeader('X-Cache', 'MISS');

        // Adjust service invalidates W1
        $userW1 = User::where('role', User::ROLE_STAFF)->first();
        $this->withHeader('Authorization', 'Bearer '.$managerToken)->getJson('/api/v1/products?warehouse_id='.$this->w1->id)->assertHeader('X-Cache', 'MISS');
        $this->withHeader('Authorization', 'Bearer '.$managerToken)->getJson('/api/v1/products?warehouse_id='.$this->w1->id)->assertHeader('X-Cache', 'HIT');

        app(InventoryService::class)->adjust($userW1, $this->p1->id, $this->w1->id, 'increase', 1, 'Audit');
        $this->withHeader('Authorization', 'Bearer '.$managerToken)->getJson('/api/v1/products?warehouse_id='.$this->w1->id)->assertHeader('X-Cache', 'MISS');
    }

    public function test_ttl_is_driven_by_configuration(): void
    {
        config(['inventory.cache_ttl' => 120]);
        $this->assertSame(120, app(InventoryCacheService::class)->ttl());
    }

    public function test_cache_failure_falls_back_to_database_without_500(): void
    {
        $token = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);

        Log::shouldReceive('warning')->atLeast()->once();
        Cache::shouldReceive('get')->andThrow(new RuntimeException('Redis connection refused'));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products')
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS')
            ->assertJsonCount(2, 'data');
    }

    public function test_cache_put_failure_still_returns_database_result_with_miss_header(): void
    {
        $token = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);

        Log::shouldReceive('warning')->once();
        Cache::shouldReceive('get')->andReturn('ver-token-1', null);
        Cache::shouldReceive('put')->andThrow(new RuntimeException('Redis write failed'));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products')
            ->assertOk()
            ->assertHeader('X-Cache', 'MISS')
            ->assertJsonCount(2, 'data');
    }

    public function test_cache_invalidation_failure_does_not_rollback_stock_mutation(): void
    {
        $token = $this->tokenFor(User::ROLE_STAFF, [$this->w1->id]);

        Log::shouldReceive('error')->once();
        Cache::shouldReceive('forever')->andThrow(new RuntimeException('Redis down during invalidation'));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/stock-movements/in', [
                'product_id' => $this->p1->id,
                'warehouse_id' => $this->w1->id,
                'quantity' => 5,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.stock.quantity', 20);

        $this->assertDatabaseHas('stocks', [
            'product_id' => $this->p1->id,
            'warehouse_id' => $this->w1->id,
            'quantity' => 20,
        ]);
    }
}
