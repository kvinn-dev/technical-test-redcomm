import { defineStore } from 'pinia';
import type { ApiSuccessResponse, AuthenticatedUser } from '~/types/api';
import { useInventoryStore } from '~/stores/inventory';

const TOKEN_STORAGE_KEY = 'projectt_auth_token';

let inFlightFetchMe: Promise<boolean> | null = null;

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null as AuthenticatedUser | null,
    token: (import.meta.client ? localStorage.getItem(TOKEN_STORAGE_KEY) : null) as string | null,
    loading: false,
    initialized: false,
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
      this.initialized = true;
      if (import.meta.client) {
        localStorage.setItem(TOKEN_STORAGE_KEY, token);
      }
    },

    clearSession() {
      this.token = null;
      this.user = null;
      this.initialized = true;
      if (import.meta.client) {
        localStorage.removeItem(TOKEN_STORAGE_KEY);
      }
      useInventoryStore().clearCache();
    },

    async login(email: string, password: string): Promise<void> {
      const { request } = useApi();
      this.loading = true;
      try {
        const res = await request<ApiSuccessResponse<{ token: string; token_type: string; user: AuthenticatedUser }>>(
          '/auth/login',
          {
            method: 'POST',
            body: { email, password },
          }
        );
        useInventoryStore().clearCache();
        this.setSession(res.data.token, res.data.user);
      } finally {
        this.loading = false;
      }
    },

    async fetchMe(): Promise<boolean> {
      if (!this.token) {
        this.initialized = true;
        return false;
      }

      if (inFlightFetchMe) {
        return inFlightFetchMe;
      }

      const { request } = useApi();
      inFlightFetchMe = (async () => {
        try {
          const res = await request<ApiSuccessResponse<{ user: AuthenticatedUser }>>('/me');
          this.user = res.data.user;
          this.initialized = true;
          return true;
        } catch {
          this.clearSession();
          return false;
        } finally {
          inFlightFetchMe = null;
        }
      })();

      return inFlightFetchMe;
    },

    async logout(): Promise<void> {
      const { request } = useApi();
      this.loading = true;
      try {
        if (this.token) {
          await request('/auth/logout', { method: 'POST' });
        }
      } catch {
        // Ignore backend logout errors; local session and cache must still be cleared.
      } finally {
        this.clearSession();
        this.loading = false;
      }
    },
  },
});
