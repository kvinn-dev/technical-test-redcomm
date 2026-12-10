<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProductIndexRequest;
use App\Services\InventoryCacheService;
use App\Services\InventoryService;
use App\Services\WarehouseScopeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly WarehouseScopeService $warehouseScope,
        private readonly InventoryCacheService $cacheService,
    ) {}

    public function index(ProductIndexRequest $request): JsonResponse
    {
        $user = $request->user();
        $filters = $request->validated();

        if (! empty($filters['warehouse_id'])) {
            $warehouseId = (int) $filters['warehouse_id'];
            $this->warehouseScope->authorizeWarehouse($user, $warehouseId);
            $effectiveWarehouseIds = [$warehouseId];
        } else {
            $effectiveWarehouseIds = $this->warehouseScope->assignedWarehouseIds($user);
        }

        $cacheKey = $this->cacheService->buildProductListKey($effectiveWarehouseIds, $filters);

        if ($cacheKey !== null) {
            $cached = $this->cacheService->getProductList($cacheKey);
            if ($cached !== null) {
                return ApiResponse::success($cached['items'], 'Products retrieved.', 200, $cached['meta'])
                    ->header('X-Cache', 'HIT');
            }
        }

        $paginator = $this->inventoryService->listProducts($user, $filters);

        $items = collect($paginator->items())->map(fn ($product) => [
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'unit' => $product->unit,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
            ] : null,
            'stocks' => $product->stocks->map(fn ($stock) => [
                'warehouse_id' => $stock->warehouse_id,
                'warehouse_name' => $stock->warehouse?->name,
                'warehouse_code' => $stock->warehouse?->code,
                'quantity' => $stock->quantity,
            ])->values()->all(),
            'reorder_level' => $product->reorder_level,
        ])->values()->all();

        $meta = [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];

        if ($cacheKey !== null) {
            $this->cacheService->putProductList($cacheKey, [
                'items' => $items,
                'meta' => $meta,
            ]);
        }

        return ApiResponse::success($items, 'Products retrieved.', 200, $meta)
            ->header('X-Cache', 'MISS');
    }
}
