import { useAuthStore } from '~/stores/auth';

export default defineNuxtRouteMiddleware(async () => {
  const authStore = useAuthStore();

  if (!authStore.token) {
    return navigateTo('/login');
  }

  if (!authStore.user) {
    const ok = await authStore.fetchMe();
    if (!ok) {
      return navigateTo('/login');
    }
  }
});
