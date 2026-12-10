import { defineStore } from 'pinia';
import type { ApiSuccessResponse, Category, PaginationMeta, Product, Warehouse } from '~/types/api';
import { useAuthStore } from '~/stores/auth';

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

const FRONTEND_CACHE_TTL_MS = 60_000;

export const useInventoryStore = defineStore('inventory', {
  state: () => ({
    products: [] as Product[],
    categories: [] as Category[],
    warehouses: [] as Warehouse[],
    loading: false,
    error: '' as string,
    lastUpdated: null as string | null,
    fromClientCache: false,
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

  actions: {
    buildCacheKey(filters: InventoryFilters): string {
      const authStore = useAuthStore();
      const userId = authStore.user?.id ?? 'guest';
      const cat = filters.category_id ?? 'all';
      const wh = filters.warehouse_id ?? 'all';
      return `u:${userId}:cat:${cat}:wh:${wh}:p:${filters.page}:pp:${filters.per_page}`;
    },

    clearCache() {
      this.products = [];
      this.categories = [];
      this.warehouses = [];
      this.lastUpdated = null;
      this.fromClientCache = false;
      this.error = '';
      this.cacheEntries = {};
    },

    invalidateProductCache() {
      this.cacheEntries = {};
    },

    async fetchReferenceData(): Promise<void> {
      const { request } = useApi();
      const [whRes, catRes] = await Promise.all([
        request<ApiSuccessResponse<Warehouse[]>>('/warehouses'),
        request<ApiSuccessResponse<Category[]>>('/categories'),
      ]);
      this.warehouses = whRes.data;
      this.categories = catRes.data;
    },

    async fetchProducts(forceRefresh = false): Promise<void> {
      const key = this.buildCacheKey(this.filters);
      const cached = this.cacheEntries[key];

      if (!forceRefresh && cached && Date.now() - cached.fetchedAt < FRONTEND_CACHE_TTL_MS) {
        this.products = cached.items;
        this.pagination = cached.meta;
        this.lastUpdated = new Date(cached.fetchedAt).toISOString();
        this.fromClientCache = true;
        this.error = '';
        return;
      }

      const { request } = useApi();
      this.loading = true;
      this.error = '';

      try {
        const query: Record<string, number> = {
          page: this.filters.page,
          per_page: this.filters.per_page,
        };
        if (this.filters.category_id !== null) {
          query.category_id = this.filters.category_id;
        }
        if (this.filters.warehouse_id !== null) {
          query.warehouse_id = this.filters.warehouse_id;
        }

        const res = await request<ApiSuccessResponse<Product[]>>('/products', { query });
        const meta: PaginationMeta = res.meta ?? {
          current_page: this.filters.page,
          per_page: this.filters.per_page,
          total: res.data.length,
          last_page: 1,
        };
        const now = Date.now();

        this.products = res.data;
        this.pagination = meta;
        this.lastUpdated = new Date(now).toISOString();
        this.fromClientCache = false;
        this.cacheEntries[key] = {
          items: res.data,
          meta,
          fetchedAt: now,
        };
      } catch (err: unknown) {
        const fetchErr = err as { statusCode?: number; data?: { message?: string } };
        if (fetchErr?.statusCode === 403) {
          this.error = fetchErr.data?.message || 'Anda tidak memiliki akses ke warehouse yang dipilih.';
        } else {
          this.error = fetchErr.data?.message || 'Gagal memuat daftar produk.';
        }
      } finally {
        this.loading = false;
      }
    },
  },
});
