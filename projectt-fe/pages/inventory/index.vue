<script setup lang="ts">
import { useAuthStore } from '~/stores/auth';
import { useInventoryStore } from '~/stores/inventory';

definePageMeta({
  middleware: 'auth',
});

const authStore = useAuthStore();
const inventoryStore = useInventoryStore();

const formattedLastUpdated = computed(() => {
  if (!inventoryStore.lastUpdated) return '-';
  return new Date(inventoryStore.lastUpdated).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  });
});

onMounted(async () => {
  if (inventoryStore.categories.length === 0 || inventoryStore.warehouses.length === 0) {
    await inventoryStore.fetchReferenceData();
  }
  await inventoryStore.fetchProducts();
});

const onFilterChange = async () => {
  inventoryStore.filters.page = 1;
  await inventoryStore.fetchProducts();
};

const goToPage = async (page: number) => {
  if (page < 1 || page > inventoryStore.pagination.last_page) return;
  inventoryStore.filters.page = page;
  await inventoryStore.fetchProducts();
};

const refreshNow = async () => {
  await inventoryStore.fetchProducts(true);
};
</script>

<template>
  <div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#14294A]">Inventory</h1>
        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
          <span>
            Last updated: <span class="font-semibold text-slate-700">{{ formattedLastUpdated }}</span>
          </span>
          <span
            v-if="inventoryStore.fromClientCache"
            class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700"
          >
            Pinia Cache
          </span>
        </div>
      </div>

      <button
        type="button"
        :disabled="inventoryStore.loading"
        class="ui-btn-secondary"
        @click="refreshNow"
      >
        <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
        </svg>
        Refresh
      </button>
    </div>

    <!-- Staff Stock Movement Form -->
    <MovementsStockMovementForm v-if="authStore.userRole === 'staff'" />

    <!-- Filters -->
    <div class="ui-card grid gap-4 p-4 sm:grid-cols-3">
      <div>
        <label for="category-filter" class="ui-label">Category</label>
        <select
          id="category-filter"
          v-model="inventoryStore.filters.category_id"
          class="ui-input"
          @change="onFilterChange"
        >
          <option :value="null">All Categories</option>
          <option v-for="cat in inventoryStore.categories" :key="cat.id" :value="cat.id">
            {{ cat.name }}
          </option>
        </select>
      </div>

      <div>
        <label for="warehouse-filter" class="ui-label">Warehouse</label>
        <select
          id="warehouse-filter"
          v-model="inventoryStore.filters.warehouse_id"
          class="ui-input"
          @change="onFilterChange"
        >
          <option :value="null">All Assigned Warehouses</option>
          <option v-for="wh in inventoryStore.warehouses" :key="wh.id" :value="wh.id">
            {{ wh.name }} ({{ wh.code }})
          </option>
        </select>
      </div>

      <div>
        <label for="per-page-filter" class="ui-label">Per Page</label>
        <select
          id="per-page-filter"
          v-model.number="inventoryStore.filters.per_page"
          class="ui-input"
          @change="onFilterChange"
        >
          <option :value="10">10 items</option>
          <option :value="20">20 items</option>
          <option :value="50">50 items</option>
        </select>
      </div>
    </div>

    <!-- Error State -->
    <div
      v-if="inventoryStore.error"
      class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
    >
      {{ inventoryStore.error }}
    </div>

    <!-- Loading State -->
    <div
      v-if="inventoryStore.loading"
      class="ui-card p-10 text-center text-sm text-slate-500"
    >
      Memuat daftar produk...
    </div>

    <!-- Empty State -->
    <div
      v-else-if="inventoryStore.products.length === 0 && !inventoryStore.error"
      class="ui-card p-10 text-center text-sm text-slate-500"
    >
      Tidak ada produk yang ditemukan untuk filter ini.
    </div>

    <!-- Product Table -->
    <div v-else-if="inventoryStore.products.length > 0" class="ui-card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
            <tr>
              <th class="px-5 py-3.5">SKU</th>
              <th class="px-5 py-3.5">Product</th>
              <th class="px-5 py-3.5">Category</th>
              <th class="px-5 py-3.5">Reorder Level</th>
              <th class="px-5 py-3.5">Stock per Warehouse</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white">
            <tr v-for="product in inventoryStore.products" :key="product.id" class="transition hover:bg-slate-50/70">
              <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-semibold text-slate-700">
                {{ product.sku }}
              </td>
              <td class="px-5 py-3.5 font-medium text-slate-900">
                {{ product.name }}
                <span class="ml-1 text-xs font-normal text-slate-400">({{ product.unit }})</span>
              </td>
              <td class="px-5 py-3.5 text-slate-600">
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                  {{ product.category?.name ?? '-' }}
                </span>
              </td>
              <td class="px-5 py-3.5 font-medium text-slate-600">{{ product.reorder_level }}</td>
              <td class="px-5 py-3.5">
                <div v-if="product.stocks.length === 0" class="text-xs text-slate-400">No stock records</div>
                <div v-else class="flex flex-wrap gap-2">
                  <span
                    v-for="stock in product.stocks"
                    :key="stock.warehouse_id"
                    :class="[
                      'inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs',
                      stock.quantity < product.reorder_level
                        ? 'border-amber-200 bg-amber-50 text-amber-800'
                        : 'border-slate-200 bg-slate-50 text-slate-700',
                    ]"
                  >
                    <span class="font-mono font-semibold">{{ stock.warehouse_code ?? stock.warehouse_name }}</span>
                    <span class="font-bold">{{ stock.quantity }}</span>
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-3 text-xs text-slate-600">
        <span>
          Page <span class="font-semibold text-slate-800">{{ inventoryStore.pagination.current_page }}</span>
          of <span class="font-semibold text-slate-800">{{ inventoryStore.pagination.last_page }}</span>
          ({{ inventoryStore.pagination.total }} items)
        </span>
        <div class="flex gap-2">
          <button
            type="button"
            :disabled="inventoryStore.pagination.current_page <= 1 || inventoryStore.loading"
            class="ui-btn-secondary !px-3 !py-1.5 !text-xs"
            @click="goToPage(inventoryStore.pagination.current_page - 1)"
          >
            Prev
          </button>
          <button
            type="button"
            :disabled="inventoryStore.pagination.current_page >= inventoryStore.pagination.last_page || inventoryStore.loading"
            class="ui-btn-secondary !px-3 !py-1.5 !text-xs"
            @click="goToPage(inventoryStore.pagination.current_page + 1)"
          >
            Next
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
