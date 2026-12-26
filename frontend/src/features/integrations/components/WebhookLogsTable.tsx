import { useState } from 'react';
import {
  useReplayWebhookMutation,
  useWebhookLogsQuery,
} from '@/features/integrations/hooks/useIntegrations';
import { Button } from '@/shared/components/ui/Button';
import { ButtonVariant } from '@/shared/components/ui/button-variants';
import { Spinner } from '@/shared/components/ui/Spinner';

export function WebhookLogsTable() {
  const [page, setPage] = useState(1);
  const logsQuery = useWebhookLogsQuery(page);
  const replayMutation = useReplayWebhookMutation();

  const logs = logsQuery.data?.data ?? [];
  const pagination = logsQuery.data?.pagination;

  return (
    <section className="rounded-[10px] border border-border bg-surface p-6">
      <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
        <div>
          <h2 className="text-lg font-semibold text-ink">Inspektur Pengiriman & Webhook</h2>
          <p className="mt-0.5 text-sm text-ink-secondary">
            Catatan pesan keluar dan masuk beserta status HTTP, latensi, dan tombol kirim ulang.
          </p>
        </div>
        <Button
          variant={ButtonVariant.Secondary}
          className="px-3 py-1.5 text-xs"
          onClick={() => void logsQuery.refetch()}
        >
          Muat Ulang Data
        </Button>
      </div>

      <div className="mt-4 overflow-x-auto">
        {logsQuery.isPending ? (
          <div className="py-8">
            <Spinner label="Memuat log webhook..." />
          </div>
        ) : logs.length === 0 ? (
          <p className="py-8 text-center text-sm text-ink-secondary">
            Belum ada catatan komunikasi webhook. Jalankan Uji Koneksi Kanal untuk mencoba.
          </p>
        ) : (
          <table className="w-full border-collapse text-left text-sm">
            <thead>
              <tr className="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                <th className="py-3 pr-4">ID</th>
                <th className="py-3 pr-4">Kanal & Arah</th>
                <th className="py-3 pr-4">Kunci Idempotensi</th>
                <th className="py-3 pr-4">HTTP & Latensi</th>
                <th className="py-3 pr-4">Status</th>
                <th className="py-3 text-right">Tindakan</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-border">
              {logs.map((log) => (
                <tr key={log.id}>
                  <td className="py-3 pr-4 font-mono text-xs text-ink tabular-nums">#{log.id}</td>
                  <td className="py-3 pr-4">
                    <p className="font-mono text-xs font-semibold text-ink">{log.channel_type}</p>
                    <p className="text-xs text-ink-muted">
                      {log.direction === 'outbound' ? 'Keluar' : 'Masuk'}
                    </p>
                  </td>
                  <td className="py-3 pr-4 font-mono text-xs text-ink-secondary">
                    {log.idempotency_key}
                  </td>
                  <td className="py-3 pr-4 font-mono text-xs text-ink tabular-nums">
                    HTTP {log.http_status ?? 200} · {log.latency_ms} ms
                  </td>
                  <td className="py-3 pr-4">
                    <span
                      className={
                        log.status === 'failed'
                          ? 'rounded bg-danger-soft px-2 py-0.5 font-mono text-xs font-semibold text-danger'
                          : 'rounded bg-ok-soft px-2 py-0.5 font-mono text-xs font-semibold text-ok'
                      }
                    >
                      {log.status}
                    </span>
                  </td>
                  <td className="py-3 text-right">
                    <Button
                      variant={ButtonVariant.Secondary}
                      className="px-3 py-1.5 text-xs"
                      disabled={replayMutation.isPending}
                      onClick={() => replayMutation.mutate(log.id)}
                    >
                      Kirim Ulang Webhook
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {pagination && pagination.last_page > 1 && (
        <div className="mt-4 flex items-center justify-between border-t border-border pt-3 text-xs text-ink-secondary">
          <span className="font-mono tabular-nums">
            Halaman {pagination.current_page} / {pagination.last_page} ({pagination.total} log)
          </span>
          <div className="flex gap-2">
            <Button
              variant={ButtonVariant.Secondary}
              className="px-2.5 py-1 text-xs"
              disabled={page <= 1}
              onClick={() => setPage((prev) => Math.max(1, prev - 1))}
            >
              Sebelumnya
            </Button>
            <Button
              variant={ButtonVariant.Secondary}
              className="px-2.5 py-1 text-xs"
              disabled={page >= pagination.last_page}
              onClick={() => setPage((prev) => prev + 1)}
            >
              Berikutnya
            </Button>
          </div>
        </div>
      )}
    </section>
  );
}
