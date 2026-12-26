import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  activateAiPromptVersion,
  createAiPromptVersion,
  getAiAgentConfigs,
  getAiExecutionLogs,
  getAiMemories,
  getAiPrompts,
  getAiProvider,
  syncAiProviderModels,
  updateAiAgentConfig,
} from '@/features/ai-center/api/aiCenter.api';
import type {
  CreateAiPromptPayload,
  UpdateAiAgentPayload,
} from '@/features/ai-center/types/ai-center.type';
import { QUERY_KEYS } from '@/shared/constants/query-keys';
import { ToastVariant, useToastStore } from '@/shared/stores/useToastStore';
import { handleApiError } from '@/shared/utils/error-handler';

export function useAiProviderQuery() {
  return useQuery({
    queryKey: QUERY_KEYS.aiCenter.provider,
    queryFn: getAiProvider,
  });
}

export function useAiAgentConfigsQuery() {
  return useQuery({
    queryKey: QUERY_KEYS.aiCenter.configs,
    queryFn: getAiAgentConfigs,
  });
}

export function useAiPromptsQuery(agentKey?: string) {
  return useQuery({
    queryKey: QUERY_KEYS.aiCenter.prompts(agentKey),
    queryFn: () => getAiPrompts(agentKey),
  });
}

export function useAiLogsQuery(page: number, agentKey?: string) {
  return useQuery({
    queryKey: QUERY_KEYS.aiCenter.logs(page, agentKey),
    queryFn: () => getAiExecutionLogs(page, agentKey),
  });
}

export function useAiMemoriesQuery() {
  return useQuery({
    queryKey: QUERY_KEYS.aiCenter.memories,
    queryFn: getAiMemories,
  });
}

export function useSyncAiModelsMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: syncAiProviderModels,
    onSuccess: (res) => {
      void queryClient.invalidateQueries({ queryKey: QUERY_KEYS.aiCenter.provider });
      pushToast(`${res.model_count} model aktif berhasil disinkronkan.`, ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal menyinkronkan katalog model.');
    },
  });
}

export function useUpdateAiAgentMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: ({ agentKey, payload }: { agentKey: string; payload: UpdateAiAgentPayload }) =>
      updateAiAgentConfig(agentKey, payload),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: QUERY_KEYS.aiCenter.configs });
      pushToast('Konfigurasi agen berhasil disimpan.', ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal menyimpan konfigurasi agen.');
    },
  });
}

export function useCreateAiPromptMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: (payload: CreateAiPromptPayload) => createAiPromptVersion(payload),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['ai', 'prompts'] });
      void queryClient.invalidateQueries({ queryKey: QUERY_KEYS.aiCenter.configs });
      pushToast('Versi prompt baru berhasil disimpan.', ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal menyimpan versi prompt.');
    },
  });
}

export function useActivateAiPromptMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: (promptId: number) => activateAiPromptVersion(promptId),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['ai', 'prompts'] });
      void queryClient.invalidateQueries({ queryKey: QUERY_KEYS.aiCenter.configs });
      pushToast('Versi prompt berhasil diaktifkan.', ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal mengaktifkan versi prompt.');
    },
  });
}
