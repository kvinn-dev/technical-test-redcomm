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
  <div class="flex min-h-screen items-center justify-center bg-[#F3F6FB] px-4 py-10">
    <div class="ui-card w-full max-w-md p-8">
      <div class="mb-7 flex items-center gap-3">
        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
          <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
          </svg>
        </div>
        <div>
          <h1 class="text-lg font-bold tracking-tight text-[#14294A]">Multi-Warehouse Inventory</h1>
          <p class="text-xs font-medium text-slate-500">Sign in to Warehouse Operations Portal</p>
        </div>
      </div>

      <div
        v-if="errorMessage"
        class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
      >
        {{ errorMessage }}
      </div>

      <form class="space-y-4" @submit.prevent="handleLogin">
        <div>
          <label for="email" class="ui-label">Email Address</label>
          <input
            id="email"
            v-model="email"
            type="email"
            required
            autocomplete="email"
            class="ui-input"
            placeholder="user@example.test"
          />
        </div>

        <div>
          <label for="password" class="ui-label">Password</label>
          <input
            id="password"
            v-model="password"
            type="password"
            required
            autocomplete="current-password"
            class="ui-input"
            placeholder="••••••••"
          />
        </div>

        <button
          type="submit"
          :disabled="authStore.loading"
          class="ui-btn-primary mt-2 w-full"
        >
          {{ authStore.loading ? 'Signing in...' : 'Sign In' }}
        </button>
      </form>
    </div>
  </div>
</template>
