import type { ReactNode } from 'react';

export interface ProtectedRouteProps {
  allowedRoles?: readonly string[];
  requiredPermission?: string;
  redirectToForbidden?: boolean;
  children: ReactNode;
}

export interface AppProvidersProps {
  children: ReactNode;
}

export interface HandledApiError {
  statusCode: number | null;
  message: string;
  fieldErrors: Record<string, string>;
}

export interface AuthContextValue {
  token: string | null;
  user: import('@/shared/types/store.type').AuthUser | null;
  isAuthenticated: boolean;
  isHydrating: boolean;
  hasRole: (...roles: string[]) => boolean;
  hasPermission: (permission: string) => boolean;
  clearSession: () => void;
}
