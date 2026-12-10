import { defineStore } from 'pinia';
import type { Category, PaginationMeta, Product, Warehouse } from '~/types/api';

export interface InventoryFilters {
  category_id: number | null;
  warehouse_id: number | null;
  page: number;
  per_page: number;
}

export interface InventoryCacheEntry {
  items: Product[];
  meta: PaginationMeta;
  fetchedAt: number;
}

export const useInventoryStore = defineStore('inventory', {
  state: () => ({
    products: [] as Product[],
    categories: [] as Category[],
    warehouses: [] as Warehouse[],
    loading: false,
    lastUpdated: null as string | null,
    filters: {
      category_id: null,
      warehouse_id: null,
      page: 1,
      per_page: 20,
    } as InventoryFilters,
    pagination: {
      current_page: 1,
      per_page: 20,
      total: 0,
      last_page: 1,
    } as PaginationMeta,
    cacheEntries: {} as Record<string, InventoryCacheEntry>,
  }),
});
