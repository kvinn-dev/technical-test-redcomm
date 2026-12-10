<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

class WarehouseScopeService
{
    /**
     * Get sorted active warehouse IDs assigned to the given user.
     *
     * @return array<int, int>
     */
    public function assignedWarehouseIds(User $user): array
    {
        return $user->warehouses()
            ->where('warehouses.is_active', true)
            ->orderBy('warehouses.id')
            ->pluck('warehouses.id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Determine whether the user is assigned to the given warehouse.
     */
    public function hasAccess(User $user, int $warehouseId): bool
    {
        return in_array($warehouseId, $this->assignedWarehouseIds($user), true);
    }

    /**
     * Ensure the user has access to the given warehouse, or throw 403.
     *
     * @throws AuthorizationException
     */
    public function authorizeWarehouse(User $user, int $warehouseId): void
    {
        if (! $this->hasAccess($user, $warehouseId)) {
            throw new AuthorizationException('You do not have access to the requested warehouse.');
        }
    }

    /**
     * Ensure the user has access to both source and destination warehouses for transfer.
     *
     * @throws AuthorizationException
     */
    public function authorizeTransferWarehouses(User $user, int $sourceWarehouseId, int $destinationWarehouseId): void
    {
        $this->authorizeWarehouse($user, $sourceWarehouseId);
        $this->authorizeWarehouse($user, $destinationWarehouseId);
    }

    /**
     * Constrain an Eloquent query to warehouses assigned to the user.
     */
    public function scopeQuery(Builder $query, User $user, string $column = 'warehouse_id'): Builder
    {
        $ids = $this->assignedWarehouseIds($user);

        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn($column, $ids);
    }
}
