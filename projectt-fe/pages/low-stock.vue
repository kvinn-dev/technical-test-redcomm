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
      <h1 class="text-2xl font-bold tracking-tight text-[#14294A]">Low Stock Products</h1>
      <p class="mt-1 text-sm text-slate-500">
        Produk dengan jumlah stok di bawah reorder level pada warehouse yang Anda akses.
      </p>
    </div>

    <div
      v-if="authStore.userRole !== 'purchasing'"
      class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
    >
      Hanya role Purchasing yang diizinkan mengakses halaman ini.
    </div>

    <template v-else>
      <div v-if="errorMessage" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        {{ errorMessage }}
      </div>

      <div v-if="loading" class="ui-card p-10 text-center text-sm text-slate-500">
        Memuat data low stock...
      </div>

      <div v-else-if="items.length === 0 && !errorMessage" class="ui-card p-10 text-center text-sm text-slate-500">
        Tidak ada produk di bawah reorder level.
      </div>

      <div v-else-if="items.length > 0" class="ui-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">SKU</th>
                <th class="px-5 py-3.5">Product</th>
                <th class="px-5 py-3.5">Warehouse</th>
                <th class="px-5 py-3.5">Current Stock</th>
                <th class="px-5 py-3.5">Reorder Level</th>
                <th class="px-5 py-3.5">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              <tr v-for="item in items" :key="`${item.product_id}-${item.warehouse_id}`" class="transition hover:bg-slate-50/70">
                <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-semibold text-slate-700">{{ item.sku }}</td>
                <td class="px-5 py-3.5 font-medium text-slate-900">
                  {{ item.name }}
                  <span v-if="item.category" class="ml-1.5 rounded bg-slate-100 px-2 py-0.5 text-xs font-normal text-slate-600">{{ item.category }}</span>
                </td>
                <td class="px-5 py-3.5 text-slate-700">{{ item.warehouse_name }} ({{ item.warehouse_code }})</td>
                <td class="px-5 py-3.5 font-bold text-amber-700">{{ item.quantity }} {{ item.unit }}</td>
                <td class="px-5 py-3.5 font-medium text-slate-600">{{ item.reorder_level }} {{ item.unit }}</td>
                <td class="px-5 py-3.5">
                  <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                    Below Reorder
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>
