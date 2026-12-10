<script setup lang="ts">
import type { ApiSuccessResponse, PaginationMeta } from '~/types/api';
import { useAuthStore } from '~/stores/auth';

definePageMeta({
  middleware: 'auth',
});

interface LowStockItem {
  product_id: number;
  sku: string;
  name: string;
  unit: string;
  category: string | null;
  warehouse_id: number;
  warehouse_name: string | null;
  warehouse_code: string | null;
  quantity: number;
  reorder_level: number;
}

const authStore = useAuthStore();
const { request } = useApi();

const items = ref<LowStockItem[]>([]);
const loading = ref(false);
const errorMessage = ref('');
const pagination = ref<PaginationMeta>({
  current_page: 1,
  per_page: 20,
  total: 0,
  last_page: 1,
});

const fetchLowStock = async (page = 1) => {
  if (authStore.userRole !== 'purchasing') return;
  loading.value = true;
  errorMessage.value = '';
  try {
    const res = await request<ApiSuccessResponse<LowStockItem[]>>('/low-stock', {
      query: { page, per_page: 20 },
    });
    items.value = res.data;
    if (res.meta) pagination.value = res.meta;
  } catch (err: unknown) {
    const fetchErr = err as { statusCode?: number; data?: { message?: string } };
    errorMessage.value = fetchErr?.data?.message || 'Gagal memuat daftar stok rendah.';
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  fetchLowStock();
});
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-xl font-semibold text-slate-900">Low Stock Products</h1>
      <p class="mt-1 text-sm text-slate-600">
        Produk dengan jumlah stok di bawah reorder level pada warehouse yang Anda akses.
      </p>
    </div>

    <div
      v-if="authStore.userRole !== 'purchasing'"
      class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
    >
      Hanya role Purchasing yang diizinkan mengakses halaman ini.
    </div>

    <template v-else>
      <div v-if="errorMessage" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <div v-if="loading" class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
        Memuat data low stock...
      </div>

      <div v-else-if="items.length === 0 && !errorMessage" class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
        Tidak ada produk di bawah reorder level.
      </div>

      <div v-else-if="items.length > 0" class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
              <tr>
                <th class="px-4 py-3">SKU</th>
                <th class="px-4 py-3">Product</th>
                <th class="px-4 py-3">Warehouse</th>
                <th class="px-4 py-3">Current Stock</th>
                <th class="px-4 py-3">Reorder Level</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <tr v-for="item in items" :key="`${item.product_id}-${item.warehouse_id}`" class="hover:bg-slate-50">
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-700">{{ item.sku }}</td>
                <td class="px-4 py-3 font-medium text-slate-900">
                  {{ item.name }}
                  <span v-if="item.category" class="ml-1 text-xs font-normal text-slate-500">({{ item.category }})</span>
                </td>
                <td class="px-4 py-3 text-slate-700">{{ item.warehouse_name }} ({{ item.warehouse_code }})</td>
                <td class="px-4 py-3 font-semibold text-amber-700">{{ item.quantity }} {{ item.unit }}</td>
                <td class="px-4 py-3 text-slate-600">{{ item.reorder_level }} {{ item.unit }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>
