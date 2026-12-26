import { useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import {
  useActivateAiPromptMutation,
  useAiLogsQuery,
  useAiPromptsQuery,
  useCreateAiPromptMutation,
} from '@/features/ai-center/hooks/useAiCenter';
import {
  createAiPromptSchema,
  type CreateAiPromptFormValues,
} from '@/features/ai-center/validation/ai-center.schema';
import { SelectField } from '@/shared/components/form/SelectField';
import { TextArea } from '@/shared/components/form/TextArea';
import { Button } from '@/shared/components/ui/Button';
import { ButtonVariant } from '@/shared/components/ui/button-variants';
import { FormActions } from '@/shared/components/ui/FormActions';
import { Modal } from '@/shared/components/ui/Modal';
import { Spinner } from '@/shared/components/ui/Spinner';

const AGENT_OPTIONS = [
  { value: 'planner', label: 'Planner Agent (Rencana 30 Hari)' },
  { value: 'auditor', label: 'Auditor Agent (Verifikasi Bukti & Diff)' },
  { value: 'messenger', label: 'Messenger Agent (Briefing & Keputusan HRD)' },
  { value: 'analyst', label: 'Analyst Agent (Beban Kerja & Skill)' },
  { value: 'mediator', label: 'Dispute Mediator Agent (Kronologi Banding)' },
  { value: 'sp_drafter', label: 'SP Drafter Agent (Draf Pembinaan & SP1-SP3)' },
] as const;

export function PromptAndLogsSection() {
  const [isPromptModalOpen, setIsPromptModalOpen] = useState(false);
  const [logPage, setLogPage] = useState(1);

  const promptsQuery = useAiPromptsQuery();
  const logsQuery = useAiLogsQuery(logPage);
  const createPromptMutation = useCreateAiPromptMutation();
  const activatePromptMutation = useActivateAiPromptMutation();

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<CreateAiPromptFormValues>({
    resolver: zodResolver(createAiPromptSchema),
    defaultValues: {
      agent_key: 'planner',
      system_prompt: '',
      user_prompt_template: '{{context_json}}',
      activate: true,
    },
  });

  async function onCreatePrompt(values: CreateAiPromptFormValues) {
    await createPromptMutation.mutateAsync(values);
    reset();
    setIsPromptModalOpen(false);
  }

  const prompts = promptsQuery.data ?? [];
  const logs = logsQuery.data?.data ?? [];
  const pagination = logsQuery.data?.pagination;

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <section className="rounded-[10px] border border-border bg-surface p-6">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
          <div>
            <h2 className="text-lg font-semibold text-ink">Versi Template Prompt</h2>
            <p className="mt-0.5 text-sm text-ink-secondary">
              Kelola riwayat instruksi dan kembalikan versi sebelumnya kapan saja.
            </p>
          </div>
          <Button
            variant={ButtonVariant.Primary}
            className="px-3.5 py-2 text-xs"
            onClick={() => setIsPromptModalOpen(true)}
          >
            Tambah Versi Prompt
          </Button>
        </div>

        <div className="mt-4 max-h-80 space-y-2.5 overflow-y-auto">
          {promptsQuery.isPending && <Spinner label="Memuat riwayat prompt..." />}
          {!promptsQuery.isPending && prompts.length === 0 && (
            <p className="py-6 text-center text-sm text-ink-secondary">
              Belum ada versi prompt tersimpan.
            </p>
          )}
          {prompts.map((item) => {
            const isActive = Boolean(item.is_active);
            return (
              <div
                key={item.id}
                className="flex items-start justify-between gap-3 rounded-lg border border-border bg-canvas p-3.5"
              >
                <div className="min-w-0">
                  <div className="flex items-center gap-2">
                    <span className="font-mono text-xs font-semibold text-ink">
                      {item.agent_key} · v{item.version}
                    </span>
                    {isActive && (
                      <span className="rounded bg-ok-soft px-2 py-0.5 text-[11px] font-semibold text-ok">
                        Aktif
                      </span>
                    )}
                  </div>
                  <p className="mt-1 line-clamp-2 text-xs text-ink-secondary">
                    {item.system_prompt}
                  </p>
                </div>
                {!isActive && (
                  <Button
                    variant={ButtonVariant.Secondary}
                    className="shrink-0 px-2.5 py-1 text-xs"
                    disabled={activatePromptMutation.isPending}
                    onClick={() => activatePromptMutation.mutate(item.id)}
                  >
                    Aktifkan Versi
                  </Button>
                )}
              </div>
            );
          })}
        </div>
      </section>

      <section className="rounded-[10px] border border-border bg-surface p-6">
        <div className="border-b border-border pb-4">
          <h2 className="text-lg font-semibold text-ink">Log Telemetri Eksekusi</h2>
          <p className="mt-0.5 text-sm text-ink-secondary">
            Pantau model terpakai, perpindahan cadangan, latensi, dan jumlah token.
          </p>
        </div>

        <div className="mt-4 overflow-x-auto">
          {logsQuery.isPending ? (
            <Spinner label="Memuat telemetri agen..." />
          ) : logs.length === 0 ? (
            <p className="py-6 text-center text-sm text-ink-secondary">
              Belum ada catatan eksekusi model.
            </p>
          ) : (
            <table className="w-full border-collapse text-left text-xs">
              <thead>
                <tr className="border-b border-border font-semibold uppercase tracking-wider text-ink-muted">
                  <th className="py-2.5 pr-3">Agen</th>
                  <th className="py-2.5 pr-3">Model</th>
                  <th className="py-2.5 pr-3">Status</th>
                  <th className="py-2.5 text-right">Latensi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                {logs.map((log) => (
                  <tr key={log.id}>
                    <td className="py-2.5 pr-3 font-mono font-medium text-ink">{log.agent_key}</td>
                    <td className="py-2.5 pr-3 font-mono text-ink-secondary">
                      {log.model_used}
                      {Boolean(log.used_fallback) && ' (cadangan)'}
                    </td>
                    <td className="py-2.5 pr-3">
                      <span
                        className={
                          log.status === 'failed'
                            ? 'rounded bg-danger-soft px-2 py-0.5 font-semibold text-danger'
                            : 'rounded bg-ok-soft px-2 py-0.5 font-semibold text-ok'
                        }
                      >
                        {log.status}
                      </span>
                    </td>
                    <td className="py-2.5 text-right font-mono text-ink tabular-nums">
                      {log.latency_ms} ms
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
              Halaman {pagination.current_page} / {pagination.last_page}
            </span>
            <div className="flex gap-2">
              <Button
                variant={ButtonVariant.Secondary}
                className="px-2.5 py-1 text-xs"
                disabled={logPage <= 1}
                onClick={() => setLogPage((prev) => Math.max(1, prev - 1))}
              >
                Sebelumnya
              </Button>
              <Button
                variant={ButtonVariant.Secondary}
                className="px-2.5 py-1 text-xs"
                disabled={logPage >= pagination.last_page}
                onClick={() => setLogPage((prev) => prev + 1)}
              >
                Berikutnya
              </Button>
            </div>
          </div>
        )}
      </section>

      <Modal
        open={isPromptModalOpen}
        onClose={() => setIsPromptModalOpen(false)}
        title="Tambah Versi Template Prompt"
      >
        <form onSubmit={handleSubmit((vals) => void onCreatePrompt(vals))} className="space-y-4">
          <SelectField
            label="Agen Spesialis"
            options={AGENT_OPTIONS}
            error={errors.agent_key?.message}
            {...register('agent_key')}
          />
          <TextArea
            label="Instruksi Sistem"
            rows={4}
            error={errors.system_prompt?.message}
            {...register('system_prompt')}
          />
          <TextArea
            label="Template Konteks Pengguna"
            rows={2}
            error={errors.user_prompt_template?.message}
            {...register('user_prompt_template')}
          />
          <FormActions
            onCancel={() => setIsPromptModalOpen(false)}
            submitLabel="Simpan Perubahan"
            submitting={createPromptMutation.isPending}
          />
        </form>
      </Modal>
    </div>
  );
}
