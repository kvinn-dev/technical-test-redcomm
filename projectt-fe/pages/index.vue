<script setup lang="ts">
import { useAuthStore } from '~/stores/auth';
import { useInventoryStore } from '~/stores/inventory';

const { baseURL } = useApi();
const authStore = useAuthStore();
const inventoryStore = useInventoryStore();
</script>

<template>
  <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-lg font-semibold text-slate-900">Frontend Setup Ready</h2>
    <p class="mt-1 text-sm text-slate-600">
      Nuxt 3, TypeScript, Tailwind CSS 3, dan Pinia telah dikonfigurasi.
    </p>

    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
      <div class="rounded bg-slate-50 p-3">
        <dt class="font-medium text-slate-500">API Base URL</dt>
        <dd class="mt-1 font-mono text-xs text-slate-800">{{ baseURL }}</dd>
      </div>
      <div class="rounded bg-slate-50 p-3">
        <dt class="font-medium text-slate-500">Auth Status</dt>
        <dd class="mt-1 text-slate-800">
          {{ authStore.isAuthenticated ? 'Authenticated' : 'Guest' }}
        </dd>
      </div>
      <div class="rounded bg-slate-50 p-3">
        <dt class="font-medium text-slate-500">Inventory Items</dt>
        <dd class="mt-1 text-slate-800">{{ inventoryStore.products.length }}</dd>
      </div>
    </dl>
  </section>
</template>
