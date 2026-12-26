import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  createChannelPairingCode,
  getChannelIdentities,
  getIntegrationChannels,
  getWebhookLogs,
  replayWebhookLog,
  testIntegrationChannel,
  updateIntegrationChannel,
} from '@/features/integrations/api/integrations.api';
import type { UpdateChannelPayload } from '@/features/integrations/types/integrations.type';
import { QUERY_KEYS } from '@/shared/constants/query-keys';
import { ToastVariant, useToastStore } from '@/shared/stores/useToastStore';
import { handleApiError } from '@/shared/utils/error-handler';

export function useIntegrationChannelsQuery() {
  return useQuery({
    queryKey: QUERY_KEYS.integrations.channels,
    queryFn: getIntegrationChannels,
  });
}

export function useChannelIdentitiesQuery() {
  return useQuery({
    queryKey: QUERY_KEYS.integrations.identities,
    queryFn: getChannelIdentities,
  });
}

export function useWebhookLogsQuery(page: number, channelType?: string) {
  return useQuery({
    queryKey: QUERY_KEYS.integrations.logs(page, channelType),
    queryFn: () => getWebhookLogs(page, channelType),
  });
}

export function useUpdateChannelMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: ({ channelId, payload }: { channelId: number; payload: UpdateChannelPayload }) =>
      updateIntegrationChannel(channelId, payload),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: QUERY_KEYS.integrations.channels });
      pushToast('Status kanal integrasi diperbarui.', ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal memperbarui kanal integrasi.');
    },
  });
}

export function useTestChannelMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: (channelId: number) => testIntegrationChannel(channelId),
    onSuccess: (res) => {
      void queryClient.invalidateQueries({ queryKey: ['integrations', 'logs'] });
      pushToast(`Tes koneksi ${res.channel_type}: ${res.status}.`, ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal menguji koneksi kanal.');
    },
  });
}

export function useGeneratePairingMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: createChannelPairingCode,
    onSuccess: (res) => {
      void queryClient.invalidateQueries({ queryKey: QUERY_KEYS.integrations.identities });
      pushToast(`Kode pairing dibuat: ${res.pairing_code}`, ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal membuat kode pairing.');
    },
  });
}

export function useReplayWebhookMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: (logId: number) => replayWebhookLog(logId),
    onSuccess: (res) => {
      void queryClient.invalidateQueries({ queryKey: ['integrations', 'logs'] });
      pushToast(`Webhook #${res.original_log_id} berhasil dikirim ulang.`, ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal mengirim ulang webhook.');
    },
  });
}
