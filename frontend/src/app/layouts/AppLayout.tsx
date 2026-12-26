import { useEffect, useState, type ReactNode } from 'react';
import { Menu, X } from 'lucide-react';
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { ROLE_PANEL_MAP, isValidUserRole, useLogoutMutation } from '@/features/auth';
import { Button } from '@/shared/components/ui/Button';
import { ButtonVariant } from '@/shared/components/ui/button-variants';
import { BRAND } from '@/shared/config/brand.config';
import { buildSidebarNavigation } from '@/shared/constants/navigation';
import { ROUTES } from '@/shared/constants/routes';
import { useAuthContext } from '@/shared/hooks/useAuthContext';
import { cn } from '@/shared/lib/utils';

interface AppLayoutProps {
  topbarSlot?: ReactNode;
}

export function AppLayout({ topbarSlot }: AppLayoutProps) {
  const navigate = useNavigate();
  const location = useLocation();
  const { user } = useAuthContext();
  const logoutMutation = useLogoutMutation();
  const [openMenuForPath, setOpenMenuForPath] = useState<string | null>(null);

  const isMobileMenuOpen = openMenuForPath === location.pathname;
  const roleLabel = isValidUserRole(user?.role) ? ROLE_PANEL_MAP[user.role].label : undefined;
  const navGroups = user ? buildSidebarNavigation(user) : [];

  useEffect(() => {
    if (!isMobileMenuOpen) return;

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') {
        setOpenMenuForPath(null);
      }
    }

    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [isMobileMenuOpen]);

  async function handleLogout() {
    try {
      await logoutMutation.mutateAsync();
    } finally {
      navigate(ROUTES.login, { replace: true });
    }
  }

  if (!user) {
    return (
      <div className="min-h-screen bg-canvas text-ink">
        <a
          href="#main-content"
          className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
        >
          Lewati ke Konten Utama
        </a>
        <main id="main-content" className="mx-auto max-w-6xl px-6 py-10">
          <Outlet />
        </main>
      </div>
    );
  }

  function renderSidebarContent() {
    return (
      <div className="flex h-full flex-col justify-between">
        <div>
          <div className="border-b border-border px-5 py-4">
            <p className="text-base font-bold tracking-tight text-ink">{BRAND.name}</p>
            <p className="mt-0.5 text-xs text-ink-secondary">{BRAND.tagline}</p>
          </div>

          <nav aria-label="Menu utama" className="space-y-5 px-3 py-4">
            {navGroups.map((group, groupIndex) => (
              <div key={group.groupLabel ?? `group-${groupIndex}`}>
                {group.groupLabel && (
                  <p className="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                    {group.groupLabel}
                  </p>
                )}
                <ul className="space-y-1">
                  {group.items.map((item) => (
                    <li key={item.to}>
                      <NavLink
                        to={item.to}
                        onClick={() => setOpenMenuForPath(null)}
                        className={({ isActive }) =>
                          cn(
                            'block rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                            isActive
                              ? 'bg-brand text-white'
                              : 'text-ink hover:bg-canvas hover:text-brand',
                          )
                        }
                      >
                        <span>{item.label}</span>
                      </NavLink>
                    </li>
                  ))}
                </ul>
              </div>
            ))}
          </nav>
        </div>

        <div className="border-t border-border p-4">
          <p className="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
            Jadwal Operasional
          </p>
          <dl className="mt-2 space-y-1 text-xs text-ink-secondary">
            <div className="flex items-center justify-between">
              <dt>Pembagian Tugas</dt>
              <dd className="font-mono font-medium text-ink tabular-nums">{BRAND.dispatchTime}</dd>
            </div>
            <div className="flex items-center justify-between">
              <dt>Batas Tugas Awal</dt>
              <dd className="font-mono font-medium text-ink tabular-nums">
                {BRAND.pullAheadCutoff}
              </dd>
            </div>
            <div className="flex items-center justify-between">
              <dt>Tenggat Laporan</dt>
              <dd className="font-mono font-medium text-ink tabular-nums">
                {BRAND.reportDeadline}
              </dd>
            </div>
          </dl>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-canvas text-ink lg:grid lg:grid-cols-[16rem_1fr]">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
      >
        Lewati ke Konten Utama
      </a>

      <aside className="hidden border-r border-border bg-surface lg:block">
        <div className="sticky top-0 h-screen overflow-y-auto">{renderSidebarContent()}</div>
      </aside>

      {isMobileMenuOpen && (
        <div className="fixed inset-0 z-40 flex lg:hidden" role="dialog" aria-modal="true">
          <button
            type="button"
            aria-label="Tutup menu navigasi"
            className="fixed inset-0 bg-ink/40"
            onClick={() => setOpenMenuForPath(null)}
          />
          <aside className="relative z-10 flex w-72 max-w-[85vw] flex-col bg-surface shadow-lg">
            <div className="flex items-center justify-end border-b border-border px-4 py-2.5">
              <button
                type="button"
                onClick={() => setOpenMenuForPath(null)}
                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-xs font-medium text-ink hover:bg-canvas"
              >
                <X className="h-4 w-4" aria-hidden="true" />
                <span>Tutup</span>
              </button>
            </div>
            <div className="flex-1 overflow-y-auto">{renderSidebarContent()}</div>
          </aside>
        </div>
      )}

      <div className="flex min-h-screen flex-col">
        <header className="sticky top-0 z-30 border-b border-border bg-surface">
          <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div className="flex items-center gap-3">
              <button
                type="button"
                aria-expanded={isMobileMenuOpen}
                aria-label="Buka menu navigasi"
                onClick={() => setOpenMenuForPath(location.pathname)}
                className="inline-flex items-center justify-center rounded-lg border border-border bg-canvas p-2 text-ink hover:border-brand lg:hidden"
              >
                <Menu className="h-5 w-5" aria-hidden="true" />
              </button>
              <div>
                <p className="text-sm font-semibold text-ink">{BRAND.companyName}</p>
                <p className="font-mono text-xs text-ink-secondary tabular-nums">
                  {user.employee_code ? `${user.employee_code} · ` : ''}
                  {roleLabel ?? 'Karyawan'}
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2.5">
              {topbarSlot}
              <span className="hidden rounded-lg border border-border bg-canvas px-3 py-1.5 text-xs font-medium text-ink-secondary sm:inline-flex">
                {user.name}
                {roleLabel ? ` · ${roleLabel}` : ''}
              </span>
              <Button
                variant={ButtonVariant.Secondary}
                disabled={logoutMutation.isPending}
                onClick={() => void handleLogout()}
                className="px-3.5 py-2 text-xs sm:text-sm"
              >
                {logoutMutation.isPending ? 'Keluar...' : 'Keluar dari Akun'}
              </Button>
            </div>
          </div>
        </header>

        <main id="main-content" className="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
