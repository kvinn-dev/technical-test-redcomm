<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Services\WarehouseScopeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function __construct(
        private readonly WarehouseScopeService $warehouseScope
    ) {}

    public function index(Request $request): JsonResponse
    {
        $warehouseIds = $this->warehouseScope->assignedWarehouseIds($request->user());

        $warehouses = Warehouse::query()
            ->whereIn('id', $warehouseIds)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_active']);

        return ApiResponse::success($warehouses, 'Assigned warehouses retrieved.');
    }
}
