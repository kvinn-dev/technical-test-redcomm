<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class InventoryCacheService
{
    public function ttl(): int
    {
        return max(1, (int) config('inventory.cache_ttl', 60));
    }

    public function versionKey(int $warehouseId): string
    {
        return "inventory:wh:{$warehouseId}:ver";
    }

    /**
     * Build a deterministic cache key for product list, or return null if cache is unavailable.
     *
     * @param  array<int, int>  $effectiveWarehouseIds
     * @param  array<string, mixed>  $filters
     */
    public function buildProductListKey(array $effectiveWarehouseIds, array $filters): ?string
    {
        sort($effectiveWarehouseIds);

        $versionParts = [];
        foreach ($effectiveWarehouseIds as $warehouseId) {
            $token = $this->getOrCreateVersionToken($warehouseId);
            if ($token === null) {
                return null;
            }
            $versionParts[] = "{$warehouseId}:{$token}";
        }

        $scopeHash = substr(hash('sha256', implode(',', $effectiveWarehouseIds)), 0, 16);
        $versionHash = substr(hash('sha256', implode('|', $versionParts)), 0, 16);

        $category = isset($filters['category_id']) && $filters['category_id'] !== '' ? (string) $filters['category_id'] : 'all';
        $warehouse = isset($filters['warehouse_id']) && $filters['warehouse_id'] !== '' ? (string) $filters['warehouse_id'] : 'all';
        $page = (int) ($filters['page'] ?? 1);
        $perPage = (int) ($filters['per_page'] ?? 20);

        return "inventory:products:scope:{$scopeHash}:ver:{$versionHash}:cat:{$category}:wh:{$warehouse}:page:{$page}:per:{$perPage}";
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getProductList(string $key): ?array
    {
        try {
            $cached = Cache::get($key);

            return is_array($cached) ? $cached : null;
        } catch (Throwable $e) {
            Log::warning('Inventory cache read failed; falling back to database.', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function putProductList(string $key, array $payload): void
    {
        try {
            Cache::put($key, $payload, $this->ttl());
        } catch (Throwable $e) {
            Log::warning('Inventory cache write failed; returning database result.', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Rotate version tokens for affected warehouses after DB commit.
     *
     * @param  array<int, int>  $warehouseIds
     */
    public function invalidateWarehouses(array $warehouseIds): void
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $warehouseIds)));

        try {
            foreach ($uniqueIds as $warehouseId) {
                Cache::forever($this->versionKey($warehouseId), (string) Str::uuid());
            }
        } catch (Throwable $e) {
            Log::error('Inventory cache invalidation failed after DB commit.', [
                'warehouse_ids' => $uniqueIds,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function getOrCreateVersionToken(int $warehouseId): ?string
    {
        $key = $this->versionKey($warehouseId);

        try {
            $token = Cache::get($key);
            if (is_string($token) && $token !== '') {
                return $token;
            }

            $newToken = (string) Str::uuid();
            Cache::add($key, $newToken);

            $resolved = Cache::get($key);

            return is_string($resolved) && $resolved !== '' ? $resolved : $newToken;
        } catch (Throwable $e) {
            Log::warning('Inventory version token read failed; bypassing cache.', [
                'warehouse_id' => $warehouseId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
