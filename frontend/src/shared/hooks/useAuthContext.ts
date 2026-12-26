import { createContext, useContext } from 'react';
import type { AuthContextValue } from '@/shared/types/app.type';

export const AuthContext = createContext<AuthContextValue | null>(null);

export function useAuthContext(): AuthContextValue {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuthContext wajib dipanggil di dalam AuthProvider.');
  }
  return context;
}
