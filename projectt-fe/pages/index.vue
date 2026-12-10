<script setup lang="ts">
import { useAuthStore } from '~/stores/auth';
import { useInventoryStore } from '~/stores/inventory';

definePageMeta({
  middleware: 'auth',
});

const authStore = useAuthStore();
const inventoryStore = useInventoryStore();

const primaryAction = computed(() => {
  switch (authStore.userRole) {
    case 'manager':
      return { label: 'Transfer Stock', to: '/transfer' };
    case 'purchasing':
      return { label: 'View Low Stock', to: '/low-stock' };
    case 'auditor':
      return { label: 'Movement History', to: '/movements' };
    default:
      return { label: 'Open Inventory', to: '/inventory' };
  }
});
</script>

<template>
  <div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#14294A]">
          Welcome back, {{ authStore.user?.name }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Ringkasan akses dan cakupan warehouse pada sesi Anda saat ini.
        </p>
      </div>

      <NuxtLink :to="primaryAction.to" class="ui-btn-primary">
        {{ primaryAction.label }}
      </NuxtLink>
    </div>

    <!-- Deep Navy KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-3">
      <div class="rounded-2xl bg-[#14294A] p-5 text-white shadow-sm">
        <div class="text-xs font-medium uppercase tracking-wider text-blue-200">Active Role</div>
        <div class="mt-2 text-2xl font-bold uppercase tracking-tight">
          {{ authStore.userRole }}
        </div>
        <div class="mt-1 text-xs text-slate-300">{{ authStore.user?.email }}</div>
      </div>

      <div class="rounded-2xl bg-[#14294A] p-5 text-white shadow-sm">
        <div class="text-xs font-medium uppercase tracking-wider text-blue-200">Assigned Warehouses</div>
        <div class="mt-2 text-3xl font-bold tracking-tight">
          {{ authStore.assignedWarehouses.length }}
        </div>
        <div class="mt-1 text-xs text-slate-300">Lokasi gudang dalam cakupan Anda</div>
      </div>

      <div class="rounded-2xl bg-[#14294A] p-5 text-white shadow-sm">
        <div class="text-xs font-medium uppercase tracking-wider text-blue-200">Loaded Products</div>
        <div class="mt-2 text-3xl font-bold tracking-tight">
          {{ inventoryStore.products.length }}
        </div>
        <div class="mt-1 text-xs text-slate-300">Item tersimpan pada state Pinia</div>
      </div>
    </div>

    <!-- Assigned Warehouses Card -->
    <section class="ui-card p-6">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-base font-semibold text-[#14294A]">Assigned Warehouses</h2>
          <p class="mt-0.5 text-xs text-slate-500">
            Seluruh operasi stok dibatasi pada daftar warehouse berikut.
          </p>
        </div>
        <NuxtLink to="/inventory" class="ui-btn-secondary !text-xs">
          Browse Inventory
        </NuxtLink>
      </div>

      <div v-if="authStore.assignedWarehouses.length === 0" class="mt-4 text-sm text-slate-500">
        Belum ada warehouse yang ditugaskan.
      </div>

      <div v-else class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <div
          v-for="wh in authStore.assignedWarehouses"
          :key="wh.id"
          class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/70 px-4 py-3"
        >
          <div>
            <div class="text-sm font-semibold text-slate-800">{{ wh.name }}</div>
            <div class="font-mono text-xs text-slate-500">{{ wh.code }}</div>
          </div>
          <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 border border-emerald-200">
            Assigned
          </span>
        </div>
      </div>
    </section>
  </div>
</template>
