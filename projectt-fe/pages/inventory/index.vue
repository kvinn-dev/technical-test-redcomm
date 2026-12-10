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
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-xl font-semibold text-slate-900">Inventory</h1>
        <p class="mt-0.5 text-xs text-slate-500">
          Last updated: <span class="font-medium text-slate-700">{{ formattedLastUpdated }}</span>
          <span v-if="inventoryStore.fromClientCache" class="ml-1.5 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">
            Pinia Cache
          </span>
        </p>
      </div>

      <button
        type="button"
        :disabled="inventoryStore.loading"
        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
        @click="refreshNow"
      >
        Refresh
      </button>
    </div>

    <!-- Staff Stock Movement Form -->
    <MovementsStockMovementForm v-if="authStore.userRole === 'staff'" />

    <!-- Filters -->
    <div class="grid gap-4 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-3">
      <div>
        <label for="category-filter" class="block text-xs font-medium text-slate-600">Category</label>
        <select
          id="category-filter"
          v-model="inventoryStore.filters.category_id"
          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
          @change="onFilterChange"
        >
          <option :value="null">All Categories</option>
          <option v-for="cat in inventoryStore.categories" :key="cat.id" :value="cat.id">
            {{ cat.name }}
          </option>
        </select>
      </div>

      <div>
        <label for="warehouse-filter" class="block text-xs font-medium text-slate-600">Warehouse</label>
        <select
          id="warehouse-filter"
          v-model="inventoryStore.filters.warehouse_id"
          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
          @change="onFilterChange"
        >
          <option :value="null">All Assigned Warehouses</option>
          <option v-for="wh in inventoryStore.warehouses" :key="wh.id" :value="wh.id">
            {{ wh.name }} ({{ wh.code }})
          </option>
        </select>
      </div>

      <div>
        <label for="per-page-filter" class="block text-xs font-medium text-slate-600">Per Page</label>
        <select
          id="per-page-filter"
          v-model.number="inventoryStore.filters.per_page"
          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
          @change="onFilterChange"
        >
          <option :value="10">10</option>
          <option :value="20">20</option>
          <option :value="50">50</option>
        </select>
      </div>
    </div>

    <!-- Error State -->
    <div
      v-if="inventoryStore.error"
      class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    >
      {{ inventoryStore.error }}
    </div>

    <!-- Loading State -->
    <div
      v-if="inventoryStore.loading"
      class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500"
    >
      Memuat daftar produk...
    </div>

    <!-- Empty State -->
    <div
      v-else-if="inventoryStore.products.length === 0 && !inventoryStore.error"
      class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500"
    >
      Tidak ada produk yang ditemukan untuk filter ini.
    </div>

    <!-- Product Table -->
    <div v-else-if="inventoryStore.products.length > 0" class="overflow-hidden rounded-lg border border-slate-200 bg-white">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
            <tr>
              <th class="px-4 py-3">SKU</th>
              <th class="px-4 py-3">Product</th>
              <th class="px-4 py-3">Category</th>
              <th class="px-4 py-3">Reorder Level</th>
              <th class="px-4 py-3">Stock per Warehouse</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-for="product in inventoryStore.products" :key="product.id" class="hover:bg-slate-50">
              <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700">{{ product.sku }}</td>
              <td class="px-4 py-3 font-medium text-slate-900">
                {{ product.name }}
                <span class="ml-1 text-xs font-normal text-slate-500">({{ product.unit }})</span>
              </td>
              <td class="px-4 py-3 text-slate-600">{{ product.category?.name ?? '-' }}</td>
              <td class="px-4 py-3 text-slate-600">{{ product.reorder_level }}</td>
              <td class="px-4 py-3">
                <div v-if="product.stocks.length === 0" class="text-xs text-slate-400">No stock records</div>
                <div v-else class="flex flex-wrap gap-2">
                  <span
                    v-for="stock in product.stocks"
                    :key="stock.warehouse_id"
                    class="inline-flex items-center gap-1 rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs"
                  >
                    <span class="font-medium text-slate-700">{{ stock.warehouse_code ?? stock.warehouse_name }}:</span>
                    <span
                      :class="stock.quantity < product.reorder_level ? 'font-semibold text-amber-700' : 'text-slate-900'"
                    >
                      {{ stock.quantity }}
                    </span>
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
        <span>
          Page {{ inventoryStore.pagination.current_page }} of {{ inventoryStore.pagination.last_page }}
          ({{ inventoryStore.pagination.total }} items)
        </span>
        <div class="flex gap-2">
          <button
            type="button"
            :disabled="inventoryStore.pagination.current_page <= 1 || inventoryStore.loading"
            class="rounded border border-slate-300 bg-white px-2.5 py-1 hover:bg-slate-100 disabled:opacity-50"
            @click="goToPage(inventoryStore.pagination.current_page - 1)"
          >
            Prev
          </button>
          <button
            type="button"
            :disabled="inventoryStore.pagination.current_page >= inventoryStore.pagination.last_page || inventoryStore.loading"
            class="rounded border border-slate-300 bg-white px-2.5 py-1 hover:bg-slate-100 disabled:opacity-50"
            @click="goToPage(inventoryStore.pagination.current_page + 1)"
          >
            Next
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
