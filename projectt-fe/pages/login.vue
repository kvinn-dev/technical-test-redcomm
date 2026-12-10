<script setup lang="ts">
import type { ApiErrorResponse } from '~/types/api';
import { useAuthStore } from '~/stores/auth';

definePageMeta({
  middleware: 'guest',
  layout: false,
});

const authStore = useAuthStore();

const email = ref('');
const password = ref('');
const errorMessage = ref('');

const handleLogin = async () => {
  errorMessage.value = '';
  try {
    await authStore.login(email.value, password.value);
    await navigateTo('/');
  } catch (err: unknown) {
    const fetchErr = err as { statusCode?: number; data?: ApiErrorResponse };
    if (fetchErr?.statusCode === 401) {
      errorMessage.value = fetchErr.data?.message || 'Email atau password salah.';
    } else if (fetchErr?.statusCode === 422) {
      const firstError = fetchErr.data?.errors
        ? Object.values(fetchErr.data.errors).flat()[0]
        : null;
      errorMessage.value = firstError || fetchErr.data?.message || 'Input tidak valid.';
    } else {
      errorMessage.value = 'Terjadi kesalahan jaringan atau server. Silakan coba lagi.';
    }
  }
};
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4">
    <div class="w-full max-w-md rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
      <div class="mb-6">
        <span class="rounded bg-slate-900 px-2 py-1 text-xs font-semibold text-white">
          INVENTORY
        </span>
        <h1 class="mt-3 text-xl font-semibold text-slate-900">Sign in</h1>
        <p class="mt-1 text-sm text-slate-600">
          Masuk untuk mengakses sistem Multi-Warehouse Inventory.
        </p>
      </div>

      <div
        v-if="errorMessage"
        class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
      >
        {{ errorMessage }}
      </div>

      <form class="space-y-4" @submit.prevent="handleLogin">
        <div>
          <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
          <input
            id="email"
            v-model="email"
            type="email"
            required
            autocomplete="email"
            class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
            placeholder="user@example.test"
          />
        </div>

        <div>
          <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
          <input
            id="password"
            v-model="password"
            type="password"
            required
            autocomplete="current-password"
            class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
          />
        </div>

        <button
          type="submit"
          :disabled="authStore.loading"
          class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50"
        >
          {{ authStore.loading ? 'Memproses...' : 'Login' }}
        </button>
      </form>
    </div>
  </div>
</template>
