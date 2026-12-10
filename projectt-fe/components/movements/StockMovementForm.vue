<script setup lang="ts">
import type { ApiErrorResponse } from '~/types/api';
import { useInventoryStore } from '~/stores/inventory';

const inventoryStore = useInventoryStore();
const { request } = useApi();

const movementType = ref<'in' | 'out'>('in');
const productId = ref<number | null>(null);
const warehouseId = ref<number | null>(null);
const quantity = ref<number>(1);
const note = ref('');
const submitting = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const handleSubmit = async () => {
  errorMessage.value = '';
  successMessage.value = '';

  if (!productId.value || !warehouseId.value) {
    errorMessage.value = 'Pilih produk dan warehouse terlebih dahulu.';
    return;
  }

  submitting.value = true;
  try {
    const endpoint = movementType.value === 'in' ? '/stock-movements/in' : '/stock-movements/out';
    await request(endpoint, {
      method: 'POST',
      body: {
        product_id: productId.value,
        warehouse_id: warehouseId.value,
        quantity: quantity.value,
        note: note.value || null,
      },
    });

    successMessage.value = movementType.value === 'in'
      ? 'Stock in berhasil dicatat.'
      : 'Stock out berhasil dicatat.';

    quantity.value = 1;
    note.value = '';

    inventoryStore.invalidateProductCache();
    await inventoryStore.fetchProducts(true);
  } catch (err: unknown) {
    const fetchErr = err as { statusCode?: number; data?: ApiErrorResponse };
    if (fetchErr?.statusCode === 422) {
      const firstError = fetchErr.data?.errors
        ? Object.values(fetchErr.data.errors).flat()[0]
        : null;
      errorMessage.value = firstError || fetchErr.data?.message || 'Validasi gagal.';
    } else if (fetchErr?.statusCode === 403) {
      errorMessage.value = fetchErr.data?.message || 'Anda tidak memiliki izin untuk operasi ini.';
    } else {
      errorMessage.value = fetchErr.data?.message || 'Gagal mencatat pergerakan stok.';
    }
  } finally {
    submitting.value = false;
  }
};
</script>

<template>
  <section class="rounded-lg border border-slate-200 bg-white p-4">
    <h2 class="text-base font-semibold text-slate-900">Record Stock Movement</h2>
    <p class="mt-0.5 text-xs text-slate-500">Catat barang masuk (in) atau keluar (out) pada warehouse Anda.</p>

    <div v-if="errorMessage" class="mt-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
      {{ errorMessage }}
    </div>
    <div v-if="successMessage" class="mt-3 rounded border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
      {{ successMessage }}
    </div>

    <form class="mt-4 grid gap-3 sm:grid-cols-5" @submit.prevent="handleSubmit">
      <div>
        <label class="block text-xs font-medium text-slate-600">Type</label>
        <select
          v-model="movementType"
          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
        >
          <option value="in">Stock In</option>
          <option value="out">Stock Out</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Product</label>
        <select
          v-model="productId"
          required
          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
        >
          <option :value="null" disabled>Select product</option>
          <option v-for="p in inventoryStore.products" :key="p.id" :value="p.id">
            {{ p.sku }} - {{ p.name }}
          </option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Warehouse</label>
        <select
          v-model="warehouseId"
          required
          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
        >
          <option :value="null" disabled>Select warehouse</option>
          <option v-for="w in inventoryStore.warehouses" :key="w.id" :value="w.id">
            {{ w.name }} ({{ w.code }})
          </option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Quantity</label>
        <input
          v-model.number="quantity"
          type="number"
          min="1"
          required
          class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
        />
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-600">Note (optional)</label>
        <div class="mt-1 flex gap-2">
          <input
            v-model="note"
            type="text"
            maxlength="500"
            placeholder="Reference"
            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
          />
          <button
            type="submit"
            :disabled="submitting"
            class="whitespace-nowrap rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50"
          >
            {{ submitting ? 'Saving...' : 'Submit' }}
          </button>
        </div>
      </div>
    </form>
  </section>
</template>
