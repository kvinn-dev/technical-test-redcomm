<script setup lang="ts">
import type { ApiSuccessResponse, MovementType, StockMovement } from '~/types/api';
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

const badgeClass = (type: MovementType) => {
  switch (type) {
    case 'in':
      return 'border-emerald-200 bg-emerald-50 text-emerald-700';
    case 'out':
      return 'border-rose-200 bg-rose-50 text-rose-700';
    case 'transfer':
      return 'border-blue-200 bg-blue-50 text-blue-700';
    case 'adjust':
      return 'border-amber-200 bg-amber-50 text-amber-700';
    default:
      return 'border-slate-200 bg-slate-100 text-slate-700';
  }
};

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
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#14294A]">Movement History</h1>
        <p class="mt-1 text-sm text-slate-500">
          Riwayat pergerakan stok append-only (read-only) pada warehouse yang Anda akses.
        </p>
      </div>
      <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-600 shadow-xs">
        Read-Only Audit View
      </span>
    </div>

    <div
      v-if="authStore.userRole !== 'auditor'"
      class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
    >
      Hanya role Auditor yang diizinkan membaca riwayat pergerakan stok.
    </div>

    <template v-else>
      <div class="ui-card max-w-md p-4">
        <label for="product-select" class="ui-label">Select Product</label>
        <select
          id="product-select"
          v-model="selectedProductId"
          class="ui-input"
          @change="fetchMovements"
        >
          <option v-for="p in inventoryStore.products" :key="p.id" :value="p.id">
            {{ p.sku }} - {{ p.name }}
          </option>
        </select>
      </div>

      <div v-if="errorMessage" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        {{ errorMessage }}
      </div>

      <div v-if="loading" class="ui-card p-10 text-center text-sm text-slate-500">
        Memuat riwayat pergerakan stok...
      </div>

      <div v-else-if="movements.length === 0 && !errorMessage" class="ui-card p-10 text-center text-sm text-slate-500">
        Belum ada riwayat pergerakan stok untuk produk ini.
      </div>

      <div v-else-if="movements.length > 0" class="ui-card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Date</th>
                <th class="px-5 py-3.5">Type</th>
                <th class="px-5 py-3.5">Warehouse</th>
                <th class="px-5 py-3.5">Quantity</th>
                <th class="px-5 py-3.5">Created By</th>
                <th class="px-5 py-3.5">Note / Transfer Ref</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              <tr v-for="m in movements" :key="m.id" class="transition hover:bg-slate-50/70">
                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600">
                  {{ new Date(m.created_at).toLocaleString('id-ID') }}
                </td>
                <td class="px-5 py-3.5">
                  <span
                    :class="[
                      'inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase',
                      badgeClass(m.type),
                    ]"
                  >
                    {{ m.type }}
                  </span>
                </td>
                <td class="px-5 py-3.5 font-medium text-slate-700">
                  {{ m.warehouse?.name ?? m.warehouse_id }}
                </td>
                <td class="px-5 py-3.5 font-semibold text-slate-900">{{ m.quantity }}</td>
                <td class="px-5 py-3.5 text-slate-600">{{ m.creator?.name ?? m.created_by }}</td>
                <td class="px-5 py-3.5 text-xs text-slate-600">
                  <div>{{ m.note || '-' }}</div>
                  <div v-if="m.transfer_reference" class="mt-0.5 font-mono text-[11px] text-blue-600">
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
