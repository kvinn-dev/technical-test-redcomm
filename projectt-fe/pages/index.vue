<script setup lang="ts">
import { useAuthStore } from '~/stores/auth';
import { useInventoryStore } from '~/stores/inventory';

definePageMeta({
  middleware: 'auth',
});

const { baseURL } = useApi();
const authStore = useAuthStore();
const inventoryStore = useInventoryStore();

const handleLogout = async () => {
  await authStore.logout();
  await navigateTo('/login');
};
</script>

<template>
  <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-lg font-semibold text-slate-900">
          Selamat datang, {{ authStore.user?.name }}
        </h2>
        <p class="mt-1 text-sm text-slate-600">
          Role: <span class="font-medium uppercase">{{ authStore.userRole }}</span>
        </p>
      </div>
      <button
        type="button"
        :disabled="authStore.loading"
        class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
        @click="handleLogout"
      >
        Logout
      </button>
    </div>

    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
      <div class="rounded bg-slate-50 p-3">
        <dt class="font-medium text-slate-500">API Base URL</dt>
        <dd class="mt-1 font-mono text-xs text-slate-800">{{ baseURL }}</dd>
      </div>
      <div class="rounded bg-slate-50 p-3">
        <dt class="font-medium text-slate-500">Assigned Warehouses</dt>
        <dd class="mt-1 text-slate-800">{{ authStore.assignedWarehouses.length }}</dd>
      </div>
      <div class="rounded bg-slate-50 p-3">
        <dt class="font-medium text-slate-500">Inventory Items</dt>
        <dd class="mt-1 text-slate-800">{{ inventoryStore.products.length }}</dd>
      </div>
    </dl>
  </section>
</template>
