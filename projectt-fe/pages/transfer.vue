<script setup lang="ts">
import type { ApiErrorResponse } from "~/types/api";
import { useAuthStore } from "~/stores/auth";
import { useInventoryStore } from "~/stores/inventory";

definePageMeta({
  middleware: "auth",
});

const authStore = useAuthStore();
const inventoryStore = useInventoryStore();
const { request } = useApi();

const productId = ref<number | null>(null);
const sourceWarehouseId = ref<number | null>(null);
const destinationWarehouseId = ref<number | null>(null);
const quantity = ref<number>(1);
const note = ref("");
const submitting = ref(false);
const errorMessage = ref("");
const successMessage = ref("");

onMounted(async () => {
  if (inventoryStore.warehouses.length === 0) {
    await inventoryStore.fetchReferenceData();
  }
  if (inventoryStore.products.length === 0) {
    await inventoryStore.fetchProducts();
  }
});

const handleTransfer = async () => {
  errorMessage.value = "";
  successMessage.value = "";

  if (
    !productId.value ||
    !sourceWarehouseId.value ||
    !destinationWarehouseId.value
  ) {
    errorMessage.value =
      "Lengkapi produk, warehouse asal, dan warehouse tujuan.";
    return;
  }

  submitting.value = true;
  try {
    await request("/stock-movements/transfer", {
      method: "POST",
      body: {
        product_id: productId.value,
        source_warehouse_id: sourceWarehouseId.value,
        destination_warehouse_id: destinationWarehouseId.value,
        quantity: quantity.value,
        note: note.value || null,
      },
    });

    successMessage.value = "Transfer stok berhasil dilakukan.";
    quantity.value = 1;
    note.value = "";

    inventoryStore.invalidateProductCache();
  } catch (err: unknown) {
    const fetchErr = err as { statusCode?: number; data?: ApiErrorResponse };
    if (fetchErr?.statusCode === 422) {
      const firstError = fetchErr.data?.errors
        ? Object.values(fetchErr.data.errors).flat()[0]
        : null;
      errorMessage.value =
        firstError || fetchErr.data?.message || "Validasi transfer gagal.";
    } else if (fetchErr?.statusCode === 403) {
      errorMessage.value =
        fetchErr.data?.message ||
        "Anda tidak memiliki izin untuk melakukan transfer.";
    } else {
      errorMessage.value =
        fetchErr.data?.message || "Gagal melakukan transfer stok.";
    }
  } finally {
    submitting.value = false;
  }
};
</script>

<template>
  <div class="mx-auto max-w-2xl space-y-6">
    <div>
      <h1 class="text-xl font-semibold text-slate-900">Stock Transfer</h1>
      <p class="mt-1 text-sm text-slate-600">
        Pindahkan stok antar-warehouse yang berada dalam cakupan akses Anda.
      </p>
    </div>

    <div
      v-if="authStore.userRole !== 'manager'"
      class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
    >
      Hanya role Manager yang diizinkan melakukan transfer stok.
    </div>

    <div v-else class="rounded-lg border border-slate-200 bg-white p-6">
      <div
        v-if="errorMessage"
        class="mb-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
      >
        {{ errorMessage }}
      </div>
      <div
        v-if="successMessage"
        class="mb-4 rounded border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700"
      >
        {{ successMessage }}
      </div>

      <form class="space-y-4" @submit.prevent="handleTransfer">
        <div>
          <label class="block text-sm font-medium text-slate-700"
            >Product</label
          >
          <select
            v-model="productId"
            required
            class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
          >
            <option :value="null" disabled>Select product</option>
            <option
              v-for="p in inventoryStore.products"
              :key="p.id"
              :value="p.id"
            >
              {{ p.sku }} - {{ p.name }}
            </option>
          </select>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="block text-sm font-medium text-slate-700"
              >Source Warehouse</label
            >
            <select
              v-model="sourceWarehouseId"
              required
              class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            >
              <option :value="null" disabled>Select source</option>
              <option
                v-for="w in inventoryStore.warehouses"
                :key="w.id"
                :value="w.id"
              >
                {{ w.name }} ({{ w.code }})
              </option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700"
              >Destination Warehouse</label
            >
            <select
              v-model="destinationWarehouseId"
              required
              class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            >
              <option :value="null" disabled>Select destination</option>
              <option
                v-for="w in inventoryStore.warehouses"
                :key="w.id"
                :value="w.id"
              >
                {{ w.name }} ({{ w.code }})
              </option>
            </select>
          </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="block text-sm font-medium text-slate-700"
              >Quantity</label
            >
            <input
              v-model.number="quantity"
              type="number"
              min="1"
              required
              class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700"
              >Note (optional)</label
            >
            <input
              v-model="note"
              type="text"
              maxlength="500"
              placeholder="Transfer reference"
              class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            />
          </div>
        </div>

        <button
          type="submit"
          :disabled="submitting"
          class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50"
        >
          {{ submitting ? "Transferring..." : "Transfer Stock" }}
        </button>
      </form>
    </div>
  </div>
</template>
