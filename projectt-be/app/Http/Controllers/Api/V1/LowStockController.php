<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\InventoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LowStockController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 20);
        $paginator = $this->inventoryService->lowStock($request->user(), $perPage);

        $items = collect($paginator->items())->map(fn ($stock) => [
            'product_id' => $stock->product_id,
            'sku' => $stock->product?->sku,
            'name' => $stock->product?->name,
            'unit' => $stock->product?->unit,
            'category' => $stock->product?->category?->name,
            'warehouse_id' => $stock->warehouse_id,
            'warehouse_name' => $stock->warehouse?->name,
            'warehouse_code' => $stock->warehouse?->code,
            'quantity' => $stock->quantity,
            'reorder_level' => $stock->product?->reorder_level,
        ])->values()->all();

        return ApiResponse::success($items, 'Low stock products retrieved.', 200, [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }
}
