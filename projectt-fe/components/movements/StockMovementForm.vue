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
  <section class="ui-card p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-base font-semibold text-[#14294A]">Record Stock Movement</h2>
        <p class="mt-0.5 text-xs text-slate-500">
          Catat barang masuk (`in`) atau keluar (`out`) pada warehouse yang ditugaskan.
        </p>
      </div>

      <!-- Segmented Movement Type Toggle -->
      <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1">
        <button
          type="button"
          :class="[
            'rounded-lg px-3 py-1.5 text-xs font-semibold transition',
            movementType === 'in'
              ? 'bg-emerald-600 text-white shadow-sm'
              : 'text-slate-600 hover:text-slate-900',
          ]"
          @click="movementType = 'in'"
        >
          Stock In (+)
        </button>
        <button
          type="button"
          :class="[
            'rounded-lg px-3 py-1.5 text-xs font-semibold transition',
            movementType === 'out'
              ? 'bg-rose-600 text-white shadow-sm'
              : 'text-slate-600 hover:text-slate-900',
          ]"
          @click="movementType = 'out'"
        >
          Stock Out (-)
        </button>
      </div>
    </div>

    <div v-if="errorMessage" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm text-rose-700">
      {{ errorMessage }}
    </div>
    <div v-if="successMessage" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-700">
      {{ successMessage }}
    </div>

    <form class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="handleSubmit">
      <div class="lg:col-span-3">
        <label class="ui-label">Product</label>
        <select v-model="productId" required class="ui-input">
          <option :value="null" disabled>Select product</option>
          <option v-for="p in inventoryStore.products" :key="p.id" :value="p.id">
            {{ p.sku }} - {{ p.name }}
          </option>
        </select>
      </div>

      <div class="lg:col-span-3">
        <label class="ui-label">Warehouse</label>
        <select v-model="warehouseId" required class="ui-input">
          <option :value="null" disabled>Select warehouse</option>
          <option v-for="w in inventoryStore.warehouses" :key="w.id" :value="w.id">
            {{ w.name }} ({{ w.code }})
          </option>
        </select>
      </div>

      <div class="lg:col-span-2">
        <label class="ui-label">Quantity</label>
        <input v-model.number="quantity" type="number" min="1" required class="ui-input" />
      </div>

      <div class="lg:col-span-2">
        <label class="ui-label">Note (optional)</label>
        <input v-model="note" type="text" maxlength="500" placeholder="Reference" class="ui-input" />
      </div>

      <div class="flex items-end lg:col-span-2">
        <button type="submit" :disabled="submitting" class="ui-btn-primary w-full">
          {{ submitting ? 'Saving...' : 'Submit' }}
        </button>
      </div>
    </form>
  </section>
</template>
