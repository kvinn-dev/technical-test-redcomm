<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(
        private readonly WarehouseScopeService $warehouseScope,
        private readonly InventoryCacheService $cacheService,
    ) {}

    public function listProducts(User $user, array $filters = []): LengthAwarePaginator
    {
        $assignedIds = $this->warehouseScope->assignedWarehouseIds($user);
        $effectiveWarehouseIds = $assignedIds;

        if (! empty($filters['warehouse_id'])) {
            $warehouseId = (int) $filters['warehouse_id'];
            $this->warehouseScope->authorizeWarehouse($user, $warehouseId);
            $effectiveWarehouseIds = [$warehouseId];
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 100);

        $query = Product::query()
            ->where('is_active', true)
            ->with([
                'category:id,name',
                'stocks' => function ($q) use ($effectiveWarehouseIds) {
                    if ($effectiveWarehouseIds === []) {
                        $q->whereRaw('1 = 0');
                    } else {
                        $q->whereIn('warehouse_id', $effectiveWarehouseIds)
                            ->with('warehouse:id,name,code')
                            ->orderBy('warehouse_id');
                    }
                },
            ])
            ->orderBy('id');

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        return $query->paginate($perPage);
    }

    public function stockIn(User $user, int $productId, int $warehouseId, int $quantity, ?string $note = null): array
    {
        $this->warehouseScope->authorizeWarehouse($user, $warehouseId);

        $result = DB::transaction(function () use ($user, $productId, $warehouseId, $quantity, $note) {
            $stock = $this->lockOrCreateStock($productId, $warehouseId);
            $stock->quantity += $quantity;
            $stock->save();

            $movement = StockMovement::create([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'type' => StockMovement::TYPE_IN,
                'quantity' => $quantity,
                'note' => $note,
                'created_by' => $user->id,
                'created_at' => now(),
            ]);

            return [
                'stock' => $stock->fresh(['product:id,sku,name', 'warehouse:id,name,code']),
                'movement' => $movement,
            ];
        });

        $this->cacheService->invalidateWarehouses([$warehouseId]);

        return $result;
    }

    public function stockOut(User $user, int $productId, int $warehouseId, int $quantity, ?string $note = null): array
    {
        $this->warehouseScope->authorizeWarehouse($user, $warehouseId);

        $result = DB::transaction(function () use ($user, $productId, $warehouseId, $quantity, $note) {
            $stock = Stock::query()
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->lockForUpdate()
                ->first();

            if (! $stock || $stock->quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => ['Requested quantity exceeds available stock.'],
                ]);
            }

            $stock->quantity -= $quantity;
            $stock->save();

            $movement = StockMovement::create([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'type' => StockMovement::TYPE_OUT,
                'quantity' => $quantity,
                'note' => $note,
                'created_by' => $user->id,
                'created_at' => now(),
            ]);

            return [
                'stock' => $stock->fresh(['product:id,sku,name', 'warehouse:id,name,code']),
                'movement' => $movement,
            ];
        });

        $this->cacheService->invalidateWarehouses([$warehouseId]);

        return $result;
    }

    public function transfer(
        User $user,
        int $productId,
        int $sourceWarehouseId,
        int $destinationWarehouseId,
        int $quantity,
        ?string $note = null
    ): array {
        if ($sourceWarehouseId === $destinationWarehouseId) {
            throw ValidationException::withMessages([
                'destination_warehouse_id' => ['Destination warehouse must be different from source warehouse.'],
            ]);
        }

        $this->warehouseScope->authorizeTransferWarehouses($user, $sourceWarehouseId, $destinationWarehouseId);

        $result = DB::transaction(function () use ($user, $productId, $sourceWarehouseId, $destinationWarehouseId, $quantity, $note) {
            // Lock in consistent warehouse_id order to prevent deadlocks under concurrent transfers.
            $firstId = min($sourceWarehouseId, $destinationWarehouseId);
            $secondId = max($sourceWarehouseId, $destinationWarehouseId);

            $firstStock = $this->lockOrCreateStock($productId, $firstId);
            $secondStock = $this->lockOrCreateStock($productId, $secondId);

            $sourceStock = $sourceWarehouseId === $firstId ? $firstStock : $secondStock;
            $destinationStock = $destinationWarehouseId === $firstId ? $firstStock : $secondStock;

            if ($sourceStock->quantity < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => ['Requested quantity exceeds available stock in source warehouse.'],
                ]);
            }

            $sourceStock->quantity -= $quantity;
            $sourceStock->save();

            $destinationStock->quantity += $quantity;
            $destinationStock->save();

            $transferReference = (string) Str::uuid();
            $now = now();

            $outMovement = StockMovement::create([
                'product_id' => $productId,
                'warehouse_id' => $sourceWarehouseId,
                'type' => StockMovement::TYPE_OUT,
                'quantity' => $quantity,
                'transfer_reference' => $transferReference,
                'note' => $note,
                'created_by' => $user->id,
                'created_at' => $now,
            ]);

            $inMovement = StockMovement::create([
                'product_id' => $productId,
                'warehouse_id' => $destinationWarehouseId,
                'type' => StockMovement::TYPE_IN,
                'quantity' => $quantity,
                'transfer_reference' => $transferReference,
                'note' => $note,
                'created_by' => $user->id,
                'created_at' => $now,
            ]);

            return [
                'transfer_reference' => $transferReference,
                'source_stock' => $sourceStock->fresh(['warehouse:id,name,code']),
                'destination_stock' => $destinationStock->fresh(['warehouse:id,name,code']),
                'movements' => [$outMovement, $inMovement],
            ];
        });

        $this->cacheService->invalidateWarehouses([$sourceWarehouseId, $destinationWarehouseId]);

        return $result;
    }

    public function adjust(
        User $user,
        int $productId,
        int $warehouseId,
        string $direction,
        int $quantity,
        ?string $note = null
    ): array {
        if (! in_array($direction, ['increase', 'decrease'], true)) {
            throw ValidationException::withMessages([
                'direction' => ['Direction must be increase or decrease.'],
            ]);
        }

        $this->warehouseScope->authorizeWarehouse($user, $warehouseId);

        $result = DB::transaction(function () use ($user, $productId, $warehouseId, $direction, $quantity, $note) {
            $stock = $this->lockOrCreateStock($productId, $warehouseId);

            if ($direction === 'decrease') {
                if ($stock->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => ['Requested adjustment exceeds available stock.'],
                    ]);
                }
                $stock->quantity -= $quantity;
            } else {
                $stock->quantity += $quantity;
            }

            $stock->save();

            $movement = StockMovement::create([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'type' => StockMovement::TYPE_ADJUST,
                'quantity' => $quantity,
                'note' => $note,
                'created_by' => $user->id,
                'created_at' => now(),
            ]);

            return [
                'stock' => $stock->fresh(['product:id,sku,name', 'warehouse:id,name,code']),
                'movement' => $movement,
            ];
        });

        $this->cacheService->invalidateWarehouses([$warehouseId]);

        return $result;
    }

    public function lowStock(User $user, int $perPage = 20): LengthAwarePaginator
    {
        $assignedIds = $this->warehouseScope->assignedWarehouseIds($user);
        $perPage = min(max($perPage, 1), 100);

        $query = Stock::query()
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->where('products.is_active', true)
            ->whereColumn('stocks.quantity', '<', 'products.reorder_level')
            ->select('stocks.*')
            ->with(['product.category:id,name', 'warehouse:id,name,code'])
            ->orderBy('stocks.quantity');

        if ($assignedIds === []) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('stocks.warehouse_id', $assignedIds);
        }

        return $query->paginate($perPage);
    }

    public function productMovements(User $user, Product $product, int $perPage = 20): LengthAwarePaginator
    {
        $assignedIds = $this->warehouseScope->assignedWarehouseIds($user);
        $perPage = min(max($perPage, 1), 100);

        $query = StockMovement::query()
            ->where('product_id', $product->id)
            ->with(['warehouse:id,name,code', 'creator:id,name,role'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($assignedIds === []) {
            $query->whereRaw('1 = 0');
        } else {
            $query->whereIn('warehouse_id', $assignedIds);
        }

        return $query->paginate($perPage);
    }

    private function lockOrCreateStock(int $productId, int $warehouseId): Stock
    {
        $stock = Stock::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if ($stock) {
            return $stock;
        }

        try {
            Stock::create([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'quantity' => 0,
            ]);
        } catch (QueryException $e) {
            // Another concurrent transaction inserted the row first; fall through to lockForUpdate().
        }

        return Stock::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
