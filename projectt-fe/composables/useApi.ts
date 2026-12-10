import type { NitroFetchOptions, NitroFetchRequest } from 'nitropack';
import { useAuthStore } from '~/stores/auth';

export function useApi() {
  const config = useRuntimeConfig();
  const authStore = useAuthStore();

  const request = async <T>(
    endpoint: string,
    options: NitroFetchOptions<NitroFetchRequest> = {}
  ): Promise<T> => {
    const headers: Record<string, string> = {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(options.headers as Record<string, string> | undefined),
    };

    if (authStore.token) {
      headers.Authorization = `Bearer ${authStore.token}`;
    }

    return await $fetch<T>(endpoint, {
      baseURL: config.public.apiBase,
      ...options,
      headers,
    });
  };

  return {
    request,
    baseURL: config.public.apiBase,
  };
}
