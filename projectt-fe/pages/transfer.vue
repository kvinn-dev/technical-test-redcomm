<script setup lang="ts">
import type { ApiErrorResponse } from '~/types/api';
import { useAuthStore } from '~/stores/auth';
import { useInventoryStore } from '~/stores/inventory';

definePageMeta({
  middleware: 'auth',
});

const authStore = useAuthStore();
const inventoryStore = useInventoryStore();
const { request } = useApi();

const productId = ref<number | null>(null);
const sourceWarehouseId = ref<number | null>(null);
const destinationWarehouseId = ref<number | null>(null);
const quantity = ref<number>(1);
const note = ref('');
const submitting = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

onMounted(async () => {
  if (inventoryStore.warehouses.length === 0) {
    await inventoryStore.fetchReferenceData();
  }
  if (inventoryStore.products.length === 0) {
    await inventoryStore.fetchProducts();
  }
});

const handleTransfer = async () => {
  errorMessage.value = '';
  successMessage.value = '';

  if (!productId.value || !sourceWarehouseId.value || !destinationWarehouseId.value) {
    errorMessage.value = 'Lengkapi produk, warehouse asal, dan warehouse tujuan.';
    return;
  }

  submitting.value = true;
  try {
    await request('/stock-movements/transfer', {
      method: 'POST',
      body: {
        product_id: productId.value,
        source_warehouse_id: sourceWarehouseId.value,
        destination_warehouse_id: destinationWarehouseId.value,
        quantity: quantity.value,
        note: note.value || null,
      },
    });

    successMessage.value = 'Transfer stok berhasil dilakukan.';
    quantity.value = 1;
    note.value = '';

    inventoryStore.invalidateProductCache();
  } catch (err: unknown) {
    const fetchErr = err as { statusCode?: number; data?: ApiErrorResponse };
    if (fetchErr?.statusCode === 422) {
      const firstError = fetchErr.data?.errors
        ? Object.values(fetchErr.data.errors).flat()[0]
        : null;
      errorMessage.value = firstError || fetchErr.data?.message || 'Validasi transfer gagal.';
    } else if (fetchErr?.statusCode === 403) {
      errorMessage.value = fetchErr.data?.message || 'Anda tidak memiliki izin untuk melakukan transfer.';
    } else {
      errorMessage.value = fetchErr.data?.message || 'Gagal melakukan transfer stok.';
    }
  } finally {
    submitting.value = false;
  }
};
</script>

<template>
  <div class="mx-auto max-w-3xl space-y-6">
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-[#14294A]">Stock Transfer</h1>
      <p class="mt-1 text-sm text-slate-500">
        Pindahkan stok antar-warehouse yang berada dalam cakupan akses Anda dalam satu transaksi atomik.
      </p>
    </div>

    <div
      v-if="authStore.userRole !== 'manager'"
      class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
    >
      Hanya role Manager yang diizinkan melakukan transfer stok.
    </div>

    <div v-else class="ui-card p-6">
      <div v-if="errorMessage" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        {{ errorMessage }}
      </div>
      <div v-if="successMessage" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
        {{ successMessage }}
      </div>

      <form class="space-y-5" @submit.prevent="handleTransfer">
        <div>
          <label class="ui-label">Product</label>
          <select v-model="productId" required class="ui-input">
            <option :value="null" disabled>Select product</option>
            <option v-for="p in inventoryStore.products" :key="p.id" :value="p.id">
              {{ p.sku }} - {{ p.name }}
            </option>
          </select>
        </div>

        <!-- Visual Distinction: Source -> Destination -->
        <div class="grid items-center gap-4 md:grid-cols-11">
          <div class="rounded-xl border border-rose-200/80 bg-rose-50/40 p-4 md:col-span-5">
            <div class="mb-2 flex items-center justify-between">
              <span class="text-xs font-bold uppercase tracking-wider text-rose-700">Source Warehouse</span>
              <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">OUT</span>
            </div>
            <select v-model="sourceWarehouseId" required class="ui-input">
              <option :value="null" disabled>Select source</option>
              <option v-for="w in inventoryStore.warehouses" :key="w.id" :value="w.id">
                {{ w.name }} ({{ w.code }})
              </option>
            </select>
          </div>

          <div class="hidden justify-center md:col-span-1 md:flex">
            <div class="flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-blue-600 shadow-xs">
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
              </svg>
            </div>
          </div>

          <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-4 md:col-span-5">
            <div class="mb-2 flex items-center justify-between">
              <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">Destination Warehouse</span>
              <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">IN</span>
            </div>
            <select v-model="destinationWarehouseId" required class="ui-input">
              <option :value="null" disabled>Select destination</option>
              <option v-for="w in inventoryStore.warehouses" :key="w.id" :value="w.id">
                {{ w.name }} ({{ w.code }})
              </option>
            </select>
          </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="ui-label">Quantity</label>
            <input v-model.number="quantity" type="number" min="1" required class="ui-input" />
          </div>

          <div>
            <label class="ui-label">Note (optional)</label>
            <input
              v-model="note"
              type="text"
              maxlength="500"
              placeholder="Transfer reference"
              class="ui-input"
            />
          </div>
        </div>

        <div class="flex justify-end pt-2">
          <button type="submit" :disabled="submitting" class="ui-btn-primary">
            {{ submitting ? 'Transferring...' : 'Confirm Transfer' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
