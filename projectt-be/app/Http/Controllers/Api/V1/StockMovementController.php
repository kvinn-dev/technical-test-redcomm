<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StockInRequest;
use App\Http\Requests\Api\V1\StockOutRequest;
use App\Http\Requests\Api\V1\StockTransferRequest;
use App\Models\Product;
use App\Services\InventoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {}

    public function storeIn(StockInRequest $request): JsonResponse
    {
        $data = $request->validated();

        $result = $this->inventoryService->stockIn(
            $request->user(),
            (int) $data['product_id'],
            (int) $data['warehouse_id'],
            (int) $data['quantity'],
            $data['note'] ?? null
        );

        return ApiResponse::success($result, 'Stock in recorded.', 201);
    }

    public function storeOut(StockOutRequest $request): JsonResponse
    {
        $data = $request->validated();

        $result = $this->inventoryService->stockOut(
            $request->user(),
            (int) $data['product_id'],
            (int) $data['warehouse_id'],
            (int) $data['quantity'],
            $data['note'] ?? null
        );

        return ApiResponse::success($result, 'Stock out recorded.', 201);
    }

    public function transfer(StockTransferRequest $request): JsonResponse
    {
        $data = $request->validated();

        $result = $this->inventoryService->transfer(
            $request->user(),
            (int) $data['product_id'],
            (int) $data['source_warehouse_id'],
            (int) $data['destination_warehouse_id'],
            (int) $data['quantity'],
            $data['note'] ?? null
        );

        return ApiResponse::success($result, 'Stock transfer recorded.', 201);
    }

    public function history(Request $request, Product $product): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 20);
        $paginator = $this->inventoryService->productMovements($request->user(), $product, $perPage);

        return ApiResponse::success($paginator->items(), 'Movement history retrieved.', 200, [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }
}
