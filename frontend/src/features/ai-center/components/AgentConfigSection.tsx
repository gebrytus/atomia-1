import { useState } from 'react';
import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { useUpdateAiAgentMutation } from '@/features/ai-center/hooks/useAiCenter';
import type { AiAgentConfig } from '@/features/ai-center/types/ai-center.type';
import {
  updateAiAgentSchema,
  type UpdateAiAgentFormValues,
} from '@/features/ai-center/validation/ai-center.schema';
import { FormField } from '@/shared/components/form/FormField';
import { Button } from '@/shared/components/ui/Button';
import { ButtonVariant } from '@/shared/components/ui/button-variants';
import { FormActions } from '@/shared/components/ui/FormActions';
import { Modal } from '@/shared/components/ui/Modal';

interface AgentConfigSectionProps {
  configs: readonly AiAgentConfig[];
  availableModels: readonly string[];
}

export function AgentConfigSection({ configs, availableModels }: AgentConfigSectionProps) {
  const [editingAgent, setEditingAgent] = useState<AiAgentConfig | null>(null);
  const updateMutation = useUpdateAiAgentMutation();

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<UpdateAiAgentFormValues>({
    resolver: zodResolver(updateAiAgentSchema),
  });

  function openEditModal(agent: AiAgentConfig) {
    setEditingAgent(agent);
    reset({
      primary_model: agent.primary_model,
      fallback_model: agent.fallback_model ?? '',
      temperature: agent.temperature,
      max_tokens: agent.max_tokens,
    });
  }

  async function onSubmit(values: UpdateAiAgentFormValues) {
    if (!editingAgent) return;
    await updateMutation.mutateAsync({
      agentKey: editingAgent.agent_key,
      payload: {
        primary_model: values.primary_model,
        fallback_model: values.fallback_model?.trim() ? values.fallback_model.trim() : null,
        temperature: values.temperature,
        max_tokens: values.max_tokens,
      },
    });
    setEditingAgent(null);
  }

  return (
    <section className="rounded-[10px] border border-border bg-surface p-6">
      <div className="border-b border-border pb-4">
        <h2 className="text-lg font-semibold text-ink">Konfigurasi 6 Agen Spesialis</h2>
        <p className="mt-1 text-sm text-ink-secondary">
          Atur model utama, model cadangan otomatis, temperatur, dan batas token per agen.
        </p>
      </div>

      <div className="mt-4 overflow-x-auto">
        <table className="w-full border-collapse text-left text-sm">
          <thead>
            <tr className="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
              <th className="py-3 pr-4">Agen</th>
              <th className="py-3 pr-4">Model Utama</th>
              <th className="py-3 pr-4">Model Cadangan</th>
              <th className="py-3 pr-4">Parameter</th>
              <th className="py-3 pr-4">Prompt Aktif</th>
              <th className="py-3 text-right">Tindakan</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-border">
            {configs.map((agent) => (
              <tr key={agent.agent_key}>
                <td className="py-3.5 pr-4">
                  <p className="font-semibold text-ink">{agent.display_name}</p>
                  <p className="font-mono text-xs text-ink-muted">{agent.agent_key}</p>
                </td>
                <td className="py-3.5 pr-4 font-mono text-xs text-ink">{agent.primary_model}</td>
                <td className="py-3.5 pr-4 font-mono text-xs text-ink-secondary">
                  {agent.fallback_model ?? '-'}
                </td>
                <td className="py-3.5 pr-4 font-mono text-xs text-ink-secondary tabular-nums">
                  T={agent.temperature.toFixed(2)} · {agent.max_tokens} tok
                </td>
                <td className="py-3.5 pr-4">
                  <span className="inline-flex rounded-md bg-brand-soft px-2 py-0.5 font-mono text-xs font-semibold text-brand tabular-nums">
                    v{agent.active_prompt_version ?? 1}
                  </span>
                </td>
                <td className="py-3.5 text-right">
                  <Button
                    variant={ButtonVariant.Secondary}
                    className="px-3 py-1.5 text-xs"
                    onClick={() => openEditModal(agent)}
                  >
                    Ubah Model Agen
                  </Button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <Modal
        open={editingAgent !== null}
        onClose={() => setEditingAgent(null)}
        title={editingAgent ? `Ubah Model — ${editingAgent.display_name}` : 'Ubah Model Agen'}
      >
        <form onSubmit={handleSubmit((vals) => void onSubmit(vals))} className="space-y-4">
          <datalist id="ninerouter-model-catalog">
            {availableModels.map((modelId) => (
              <option key={modelId} value={modelId} />
            ))}
          </datalist>

          <FormField
            label="Model Utama"
            list="ninerouter-model-catalog"
            error={errors.primary_model?.message}
            {...register('primary_model')}
          />
          <FormField
            label="Model Cadangan"
            list="ninerouter-model-catalog"
            error={errors.fallback_model?.message}
            {...register('fallback_model')}
          />
          <div className="grid gap-4 sm:grid-cols-2">
            <FormField
              label="Temperatur (0 - 2)"
              type="number"
              step="0.05"
              error={errors.temperature?.message}
              {...register('temperature', { valueAsNumber: true })}
            />
            <FormField
              label="Maksimal Token"
              type="number"
              step="128"
              error={errors.max_tokens?.message}
              {...register('max_tokens', { valueAsNumber: true })}
            />
          </div>

          <FormActions
            onCancel={() => setEditingAgent(null)}
            submitLabel="Simpan Perubahan"
            submitting={updateMutation.isPending}
          />
        </form>
      </Modal>
    </section>
  );
}
