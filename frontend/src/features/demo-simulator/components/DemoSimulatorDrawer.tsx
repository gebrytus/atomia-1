import { useEffect, useState } from 'react';
import { Clock, X } from 'lucide-react';
import {
  useDemoStageMutation,
  useDemoStateQuery,
} from '@/features/demo-simulator/hooks/useDemoSimulator';
import type { DemoActionEndpoint } from '@/features/demo-simulator/types/demo-simulator.type';
import { Button } from '@/shared/components/ui/Button';
import { ButtonVariant } from '@/shared/components/ui/button-variants';
import { useAuthContext } from '@/shared/hooks/useAuthContext';

const DEMO_STEPS: readonly {
  action: DemoActionEndpoint;
  label: string;
  helper: string;
}[] = [
  {
    action: 'simulate-0400',
    label: 'Jalankan Pukul 04:00',
    helper: 'Bagikan tugas harian, sinkronkan Issue Git, dan kirim briefing pagi.',
  },
  {
    action: 'simulate-git-pr',
    label: 'Simulasikan PR GitHub',
    helper: 'Kirim webhook Pull Request terverifikasi ke lampiran bukti otomatis.',
  },
  {
    action: 'simulate-1200',
    label: 'Jalankan Pukul 12:00',
    helper: 'Kirim laporan lebih awal, lulus verifikasi, dan buka tugas besok (0 penalti).',
  },
  {
    action: 'simulate-1700',
    label: 'Jalankan Pukul 17:00',
    helper: 'Evaluasi sore: tugas lebih awal aman 0 penalti, tugas wajib terlewat ke HRD.',
  },
  {
    action: 'simulate-burnout',
    label: 'Pindai Beban Kerja',
    helper: 'Deteksi risiko lembur berlebih dan buat rekomendasi pindah tugas.',
  },
] as const;

export function DemoSimulatorDrawer() {
  const { hasPermission } = useAuthContext();
  const [isOpen, setIsOpen] = useState(false);

  const canRunDemo = hasPermission('run_demo_simulator');
  const stateQuery = useDemoStateQuery(canRunDemo && isOpen);
  const stageMutation = useDemoStageMutation();

  useEffect(() => {
    if (!isOpen) return;

    function onKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') {
        setIsOpen(false);
      }
    }

    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [isOpen]);

  if (!canRunDemo) {
    return null;
  }

  const snapshot = stateQuery.data;

  return (
    <>
      <Button
        variant={ButtonVariant.Secondary}
        onClick={() => setIsOpen(true)}
        className="gap-1.5 px-3 py-2 text-xs sm:text-sm"
      >
        <Clock className="h-4 w-4" aria-hidden="true" />
        <span>Simulator Siklus</span>
      </Button>

      {isOpen && (
        <div
          className="fixed inset-0 z-50 flex justify-end"
          role="dialog"
          aria-modal="true"
          aria-label="Simulator Siklus Operasional"
        >
          <button
            type="button"
            aria-label="Tutup panel simulator"
            className="fixed inset-0 bg-ink/40"
            onClick={() => setIsOpen(false)}
          />

          <div className="relative z-10 flex h-full w-full max-w-md flex-col border-l border-border bg-surface shadow-xl">
            <div className="flex items-center justify-between border-b border-border px-5 py-4">
              <div>
                <h2 className="text-base font-bold text-ink">Simulator Siklus Operasional</h2>
                <p className="text-xs text-ink-secondary">
                  Uji alur 04:00 hingga 17:00 WIB dalam 1 klik per tahap.
                </p>
              </div>
              <button
                type="button"
                onClick={() => setIsOpen(false)}
                className="inline-flex items-center gap-1 rounded-lg border border-border px-2.5 py-1.5 text-xs font-medium text-ink hover:bg-canvas"
              >
                <X className="h-4 w-4" aria-hidden="true" />
                <span>Tutup</span>
              </button>
            </div>

            <div className="flex-1 space-y-5 overflow-y-auto p-5">
              <div className="grid grid-cols-2 gap-2.5">
                <div className="rounded-lg border border-border bg-canvas p-3">
                  <p className="text-[11px] font-medium text-ink-secondary">Tugas Aktif / Selesai</p>
                  <p className="mt-0.5 font-mono text-lg font-semibold text-ink tabular-nums">
                    {snapshot?.in_progress_tasks ?? 0} / {snapshot?.completed_tasks ?? 0}
                  </p>
                </div>
                <div className="rounded-lg border border-border bg-canvas p-3">
                  <p className="text-[11px] font-medium text-ink-secondary">Tugas Lebih Awal</p>
                  <p className="mt-0.5 font-mono text-lg font-semibold text-pull tabular-nums">
                    {snapshot?.pull_ahead_tasks ?? 0}
                  </p>
                </div>
                <div className="rounded-lg border border-border bg-canvas p-3">
                  <p className="text-[11px] font-medium text-ink-secondary">Bukti Diff Git</p>
                  <p className="mt-0.5 font-mono text-lg font-semibold text-ok tabular-nums">
                    {snapshot?.auto_git_evidences ?? 0}
                  </p>
                </div>
                <div className="rounded-lg border border-border bg-canvas p-3">
                  <p className="text-[11px] font-medium text-ink-secondary">Antrean Tinjauan HRD</p>
                  <p className="mt-0.5 font-mono text-lg font-semibold text-warn tabular-nums">
                    {snapshot?.pending_hrd_reviews ?? 0}
                  </p>
                </div>
              </div>

              <div className="space-y-2.5">
                {DEMO_STEPS.map((step, idx) => (
                  <div
                    key={step.action}
                    className="rounded-lg border border-border bg-canvas p-3.5"
                  >
                    <div className="flex items-center justify-between gap-2">
                      <p className="font-mono text-xs font-semibold text-brand tabular-nums">
                        Tahap 0{idx + 1}
                      </p>
                      <Button
                        variant={ButtonVariant.Primary}
                        className="px-3 py-1.5 text-xs"
                        disabled={stageMutation.isPending}
                        onClick={() => stageMutation.mutate(step.action)}
                      >
                        {step.label}
                      </Button>
                    </div>
                    <p className="mt-1.5 text-xs text-ink-secondary">{step.helper}</p>
                  </div>
                ))}
              </div>
            </div>

            <div className="border-t border-border p-4">
              <Button
                variant={ButtonVariant.Danger}
                className="w-full"
                disabled={stageMutation.isPending}
                onClick={() => stageMutation.mutate('reset')}
              >
                Atur Ulang Data Simulasi
              </Button>
            </div>
          </div>
        </div>
      )}
    </>
  );
}
