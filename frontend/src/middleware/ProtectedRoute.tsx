import { Navigate } from 'react-router-dom';
import { resolveRoleHomeRoute } from '@/features/auth';
import { Spinner } from '@/shared/components/ui/Spinner';
import { ROUTES } from '@/shared/constants/routes';
import { useAuthContext } from '@/shared/hooks/useAuthContext';
import type { ProtectedRouteProps } from '@/shared/types/app.type';

export function ProtectedRoute({
  allowedRoles,
  requiredPermission,
  redirectToForbidden = false,
  children,
}: ProtectedRouteProps) {
  const { token, user, isHydrating, hasPermission } = useAuthContext();

  if (!token) {
    return <Navigate to={ROUTES.login} replace />;
  }

  if (!user && isHydrating) {
    return (
      <div className="flex justify-center py-12">
        <Spinner label="Memeriksa sesi akun..." />
      </div>
    );
  }

  if (!user) {
    return <Navigate to={ROUTES.login} replace />;
  }

  if (requiredPermission && !hasPermission(requiredPermission)) {
    return <Navigate to={ROUTES.forbidden} replace />;
  }

  if (allowedRoles && !allowedRoles.includes(user.role ?? '')) {
    const fallbackTarget = redirectToForbidden
      ? ROUTES.forbidden
      : resolveRoleHomeRoute(user.role);
    return <Navigate to={fallbackTarget} replace />;
  }

  return <>{children}</>;
}
