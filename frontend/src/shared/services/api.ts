import axios from 'axios';
import { env } from '@/shared/config/env';
import { ROUTES } from '@/shared/constants/routes';
import { useAuthStore } from '@/shared/stores/useAuthStore';

export const apiClient = axios.create({
  baseURL: env.apiBaseUrl,
  timeout: 25_000,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

apiClient.interceptors.request.use((config) => {
  const token = useAuthStore.getState().token;
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

apiClient.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    if (axios.isAxiosError(error) && error.response?.status === 401) {
      const requestUrl = error.config?.url ?? '';
      const isLoginAttempt = requestUrl.includes('/auth/login');

      if (!isLoginAttempt) {
        useAuthStore.getState().clearSession();
        if (typeof window !== 'undefined' && window.location.pathname !== ROUTES.login) {
          window.history.pushState(null, '', ROUTES.login);
          window.dispatchEvent(new PopStateEvent('popstate'));
        }
      }
    }

    return Promise.reject(error);
  },
);
