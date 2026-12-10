<script setup lang="ts">
import { useAuthStore } from '~/stores/auth';

const authStore = useAuthStore();
const mobileMenuOpen = ref(false);

const navItems = computed(() => {
  const role = authStore.userRole;
  const items = [
    { label: 'Overview', to: '/', icon: 'home' },
    { label: 'Inventory', to: '/inventory', icon: 'box' },
  ];

  if (role === 'manager') {
    items.push({ label: 'Transfer', to: '/transfer', icon: 'transfer' });
  }
  if (role === 'purchasing') {
    items.push({ label: 'Low Stock', to: '/low-stock', icon: 'alert' });
  }
  if (role === 'auditor') {
    items.push({ label: 'Movements', to: '/movements', icon: 'history' });
  }

  return items;
});

const userInitials = computed(() => {
  const name = authStore.user?.name?.trim() || 'U';
  return name
    .split(/\s+/)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase() ?? '')
    .join('');
});

const handleLogout = async () => {
  mobileMenuOpen.value = false;
  await authStore.logout();
  await navigateTo('/login');
};
</script>

<template>
  <div class="flex min-h-screen bg-[#F3F6FB] text-slate-900">
    <!-- Mobile Drawer Backdrop -->
    <div
      v-if="mobileMenuOpen"
      class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-xs lg:hidden"
      @click="mobileMenuOpen = false"
    />

    <!-- Sidebar -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200/80 bg-white transition-transform duration-200 lg:static lg:translate-x-0',
        mobileMenuOpen ? 'translate-x-0' : '-translate-x-full',
      ]"
    >
      <div class="flex h-16 items-center justify-between border-b border-slate-100 px-5">
        <NuxtLink to="/" class="flex items-center gap-3" @click="mobileMenuOpen = false">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
          </div>
          <div>
            <div class="text-sm font-bold tracking-tight text-[#14294A]">Multi-Warehouse</div>
            <div class="text-[11px] font-medium text-slate-400">Inventory System</div>
          </div>
        </NuxtLink>

        <button
          type="button"
          class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
          @click="mobileMenuOpen = false"
        >
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <nav v-if="authStore.isAuthenticated" class="flex-1 space-y-1 px-3 py-4">
        <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
          Navigation
        </div>
        <NuxtLink
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          active-class="bg-blue-50 text-blue-700 font-semibold"
          class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
          @click="mobileMenuOpen = false"
        >
          <svg v-if="item.icon === 'home'" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
          </svg>
          <svg v-else-if="item.icon === 'box'" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
          </svg>
          <svg v-else-if="item.icon === 'transfer'" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
          </svg>
          <svg v-else-if="item.icon === 'alert'" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
          <svg v-else class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span>{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <!-- Sidebar Footer: Assigned Warehouses -->
      <div v-if="authStore.isAuthenticated" class="border-t border-slate-100 p-4">
        <div class="rounded-xl bg-slate-50 p-3">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
            Assigned Warehouses
          </div>
          <div class="mt-1.5 flex flex-wrap gap-1.5">
            <span
              v-for="wh in authStore.assignedWarehouses"
              :key="wh.id"
              class="rounded-md border border-slate-200 bg-white px-2 py-0.5 font-mono text-[11px] font-medium text-slate-700"
            >
              {{ wh.code }}
            </span>
          </div>
        </div>
      </div>
    </aside>

    <!-- Main Area -->
    <div class="flex min-w-0 flex-1 flex-col">
      <!-- Topbar -->
      <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur-sm sm:px-6">
        <div class="flex items-center gap-3">
          <button
            type="button"
            class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
            @click="mobileMenuOpen = true"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
          <span class="hidden text-xs font-medium text-slate-400 sm:inline">
            Warehouse Operations Portal
          </span>
        </div>

        <div v-if="authStore.isAuthenticated" class="flex items-center gap-3">
          <div class="flex items-center gap-2.5 rounded-full border border-slate-200/80 bg-slate-50/80 py-1 pl-1.5 pr-3">
            <div class="flex h-7 w-7 items-center justify-center rounded-full bg-[#14294A] text-xs font-semibold text-white">
              {{ userInitials }}
            </div>
            <div class="hidden text-left sm:block">
              <div class="text-xs font-semibold leading-tight text-slate-800">{{ authStore.user?.name }}</div>
              <div class="text-[10px] font-semibold uppercase tracking-wide text-blue-600">{{ authStore.userRole }}</div>
            </div>
          </div>

          <button
            type="button"
            :disabled="authStore.loading"
            class="ui-btn-secondary !py-1.5 !text-xs"
            @click="handleLogout"
          >
            Logout
          </button>
        </div>
      </header>

      <!-- Page Content -->
      <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
        <slot />
      </main>
    </div>
  </div>
</template>
