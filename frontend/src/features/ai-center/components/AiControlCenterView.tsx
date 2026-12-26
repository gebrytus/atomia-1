import { AgentConfigSection } from '@/features/ai-center/components/AgentConfigSection';
import { PromptAndLogsSection } from '@/features/ai-center/components/PromptAndLogsSection';
import {
  useAiAgentConfigsQuery,
  useAiProviderQuery,
  useSyncAiModelsMutation,
} from '@/features/ai-center/hooks/useAiCenter';
import { PageTemplate } from '@/shared/components/layout/PageTemplate';
import { Button } from '@/shared/components/ui/Button';
import { StatePanel } from '@/shared/components/ui/StatePanel';

export function AiControlCenterView() {
  const providerQuery = useAiProviderQuery();
  const configsQuery = useAiAgentConfigsQuery();
  const syncMutation = useSyncAiModelsMutation();

  if (providerQuery.isPending || configsQuery.isPending) {
    return (
      <PageTemplate
        title="Pusat Model 9Router"
        subtitle="Kelola server model, pemetaan 6 agen spesialis, versi prompt, dan log telemetri."
      >
        <StatePanel variant="loading" title="Memuat konfigurasi pusat model..." />
      </PageTemplate>
    );
  }

  if (providerQuery.isError || configsQuery.isError) {
    return (
      <PageTemplate
        title="Pusat Model 9Router"
        subtitle="Kelola server model, pemetaan 6 agen spesialis, versi prompt, dan log telemetri."
      >
        <StatePanel
          variant="error"
          onAction={() => {
            void providerQuery.refetch();
            void configsQuery.refetch();
          }}
        />
      </PageTemplate>
    );
  }

  const provider = providerQuery.data;
  const configs = configsQuery.data ?? [];

  return (
    <PageTemplate
      title="Pusat Model 9Router"
      subtitle="Kelola koneksi katalog model, perutean utama dan cadangan 6 agen, versi prompt, serta telemetri."
      actions={
        <Button
          disabled={syncMutation.isPending}
          onClick={() => syncMutation.mutate()}
        >
          {syncMutation.isPending ? 'Menyinkronkan...' : 'Sinkronkan Katalog Model'}
        </Button>
      }
      metrics={[
        {
          label: 'Server Aktif',
          value: provider?.name ?? '9Router',
          helper: provider?.base_url ?? '-',
        },
        {
          label: 'Katalog Model Tersedia',
          value: provider?.model_count ?? 0,
          helper: 'Tersinkron dari /v1/models',
        },
        {
          label: 'Agen Spesialis Aktif',
          value: configs.filter((item) => item.is_active).length,
          helper: 'Dari total 6 agen sistem',
        },
        {
          label: 'Mode JSON Native',
          value: configs.filter((item) => item.native_json_mode).length,
          helper: 'Otomatis untuk provider cx/*',
        },
      ]}
    >
      <AgentConfigSection
        configs={configs}
        availableModels={provider?.available_models ?? []}
      />
      <PromptAndLogsSection />
    </PageTemplate>
  );
}
