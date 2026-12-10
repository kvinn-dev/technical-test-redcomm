<script setup lang="ts">
import { useAuthStore } from "~/stores/auth";

const authStore = useAuthStore();

const navItems = computed(() => {
  const role = authStore.userRole;
  const items = [
    { label: "Overview", to: "/" },
    { label: "Inventory", to: "/inventory" },
  ];

  if (role === "manager") {
    items.push({ label: "Transfer", to: "/transfer" });
  }
  if (role === "purchasing") {
    items.push({ label: "Low Stock", to: "/low-stock" });
  }
  if (role === "auditor") {
    items.push({ label: "Movements", to: "/movements" });
  }

  return items;
});

const handleLogout = async () => {
  await authStore.logout();
  await navigateTo("/login");
};
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
      <div
        class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3"
      >
        <div class="flex items-center gap-6">
          <NuxtLink to="/" class="flex items-center gap-2.5">
            <span
              class="rounded bg-slate-900 px-2 py-1 text-xs font-semibold text-white"
            >
              INVENTORY
            </span>
            <span class="text-sm font-semibold text-slate-800"
              >Multi-Warehouse</span
            >
          </NuxtLink>

          <nav
            v-if="authStore.isAuthenticated"
            class="flex items-center gap-4 text-sm"
          >
            <NuxtLink
              v-for="item in navItems"
              :key="item.to"
              :to="item.to"
              active-class="font-semibold text-slate-900"
              class="text-slate-600 hover:text-slate-900"
            >
              {{ item.label }}
            </NuxtLink>
          </nav>
        </div>

        <div
          v-if="authStore.isAuthenticated"
          class="flex items-center gap-3 text-sm"
        >
          <div class="hidden text-right sm:block">
            <div class="font-medium text-slate-800">
              {{ authStore.user?.name }}
            </div>
            <div class="text-xs text-slate-500">
              <span class="uppercase">{{ authStore.userRole }}</span>
              <span v-if="authStore.assignedWarehouses.length">
                ·
                {{ authStore.assignedWarehouses.map((w) => w.code).join(", ") }}
              </span>
            </div>
          </div>
          <button
            type="button"
            :disabled="authStore.loading"
            class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
            @click="handleLogout"
          >
            Logout
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
      <slot />
    </main>
  </div>
</template>
