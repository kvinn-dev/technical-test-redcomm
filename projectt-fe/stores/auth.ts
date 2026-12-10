import { defineStore } from 'pinia';
import type { AuthenticatedUser } from '~/types/api';

const TOKEN_STORAGE_KEY = 'projectt_auth_token';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null as AuthenticatedUser | null,
    token: (import.meta.client ? localStorage.getItem(TOKEN_STORAGE_KEY) : null) as string | null,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => Boolean(state.token && state.user),
    userRole: (state) => state.user?.role ?? null,
    assignedWarehouses: (state) => state.user?.warehouses ?? [],
  },

  actions: {
    setSession(token: string, user: AuthenticatedUser) {
      this.token = token;
      this.user = user;
      if (import.meta.client) {
        localStorage.setItem(TOKEN_STORAGE_KEY, token);
      }
    },

    clearSession() {
      this.token = null;
      this.user = null;
      if (import.meta.client) {
        localStorage.removeItem(TOKEN_STORAGE_KEY);
      }
    },
  },
});
