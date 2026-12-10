<script setup lang="ts">
import type { ApiSuccessResponse, StockMovement } from '~/types/api';
import { useAuthStore } from '~/stores/auth';
import { useInventoryStore } from '~/stores/inventory';

definePageMeta({
  middleware: 'auth',
});

const authStore = useAuthStore();
const inventoryStore = useInventoryStore();
const { request } = useApi();

const selectedProductId = ref<number | null>(null);
const movements = ref<StockMovement[]>([]);
const loading = ref(false);
const errorMessage = ref('');

onMounted(async () => {
  if (authStore.userRole !== 'auditor') return;
  if (inventoryStore.products.length === 0) {
    await inventoryStore.fetchProducts();
  }
  if (inventoryStore.products.length > 0) {
    selectedProductId.value = inventoryStore.products[0].id;
    await fetchMovements();
  }
});

const fetchMovements = async () => {
  if (!selectedProductId.value || authStore.userRole !== 'auditor') return;
  loading.value = true;
  errorMessage.value = '';
  try {
    const res = await request<ApiSuccessResponse<StockMovement[]>>(
      `/products/${selectedProductId.value}/movements`,
      { query: { per_page: 50 } }
    );
    movements.value = res.data;
  } catch (err: unknown) {
    const fetchErr = err as { data?: { message?: string } };
    errorMessage.value = fetchErr?.data?.message || 'Gagal memuat riwayat pergerakan stok.';
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-xl font-semibold text-slate-900">Movement History (Read-Only)</h1>
      <p class="mt-1 text-sm text-slate-600">
        Riwayat pergerakan stok append-only berdasarkan produk pada warehouse yang Anda akses.
      </p>
    </div>

    <div
      v-if="authStore.userRole !== 'auditor'"
      class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
    >
      Hanya role Auditor yang diizinkan membaca riwayat pergerakan stok.
    </div>

    <template v-else>
      <div class="max-w-md rounded-lg border border-slate-200 bg-white p-4">
        <label for="product-select" class="block text-xs font-medium text-slate-600">Select Product</label>
        <select
          id="product-select"
          v-model="selectedProductId"
          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
          @change="fetchMovements"
        >
          <option v-for="p in inventoryStore.products" :key="p.id" :value="p.id">
            {{ p.sku }} - {{ p.name }}
          </option>
        </select>
      </div>

      <div v-if="errorMessage" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <div v-if="loading" class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
        Memuat riwayat pergerakan stok...
      </div>

      <div v-else-if="movements.length === 0 && !errorMessage" class="rounded-lg border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
        Belum ada riwayat pergerakan stok untuk produk ini.
      </div>

      <div v-else-if="movements.length > 0" class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
              <tr>
                <th class="px-4 py-3">Date</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3">Warehouse</th>
                <th class="px-4 py-3">Quantity</th>
                <th class="px-4 py-3">By</th>
                <th class="px-4 py-3">Note / Ref</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <tr v-for="m in movements" :key="m.id" class="hover:bg-slate-50">
                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                  {{ new Date(m.created_at).toLocaleString('id-ID') }}
                </td>
                <td class="px-4 py-3">
                  <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold uppercase text-slate-700">
                    {{ m.type }}
                  </span>
                </td>
                <td class="px-4 py-3 text-slate-700">
                  {{ m.warehouse?.name ?? m.warehouse_id }}
                </td>
                <td class="px-4 py-3 font-medium text-slate-900">{{ m.quantity }}</td>
                <td class="px-4 py-3 text-slate-600">{{ m.creator?.name ?? m.created_by }}</td>
                <td class="px-4 py-3 text-xs text-slate-500">
                  <div>{{ m.note || '-' }}</div>
                  <div v-if="m.transfer_reference" class="font-mono text-[11px] text-slate-400">
                    ref: {{ m.transfer_reference }}
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>
