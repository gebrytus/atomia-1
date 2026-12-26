import { useEffect } from 'react';
import { useCurrentUserQuery } from '@/features/auth';
import { AuthContext } from '@/shared/hooks/useAuthContext';
import { useAuthStore } from '@/shared/stores/useAuthStore';
import type { AppProvidersProps, AuthContextValue } from '@/shared/types/app.type';

export function AuthProvider({ children }: AppProvidersProps) {
  const token = useAuthStore((state) => state.token);
  const user = useAuthStore((state) => state.user);
  const setSession = useAuthStore((state) => state.setSession);
  const clearSession = useAuthStore((state) => state.clearSession);

  const shouldHydrate = Boolean(token) && user === null;
  const { data: fetchedUser, isPending, isError } = useCurrentUserQuery(shouldHydrate);

  useEffect(() => {
    if (token && fetchedUser) {
      setSession(token, fetchedUser);
    }
  }, [token, fetchedUser, setSession]);

  useEffect(() => {
    if (isError) {
      clearSession();
    }
  }, [isError, clearSession]);

  const activeUser = user ?? fetchedUser ?? null;

  const value: AuthContextValue = {
    token,
    user: activeUser,
    isAuthenticated: Boolean(token && activeUser),
    isHydrating: shouldHydrate && isPending,
    hasRole: (...roles: string[]) => Boolean(activeUser?.role && roles.includes(activeUser.role)),
    hasPermission: (permission: string) =>
      Boolean(
        activeUser?.role === 'super_admin' ||
          activeUser?.permissions?.includes(permission),
      ),
    clearSession,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
