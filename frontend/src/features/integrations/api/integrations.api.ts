import { apiClient } from '@/shared/services/api';
import type { ApiPaginatedResponse, ApiSuccessResponse } from '@/shared/types/api-response.type';
import type {
  ChannelIdentity,
  IntegrationChannel,
  PairingCodeResult,
  ReplayWebhookResult,
  TestChannelResult,
  UpdateChannelPayload,
  WebhookLogItem,
} from '@/features/integrations/types/integrations.type';

export async function getIntegrationChannels(): Promise<IntegrationChannel[]> {
  const { data } = await apiClient.get<ApiSuccessResponse<IntegrationChannel[]>>(
    '/integrations/channels',
  );
  return data.data;
}

export async function updateIntegrationChannel(
  channelId: number,
  payload: UpdateChannelPayload,
): Promise<IntegrationChannel> {
  const { data } = await apiClient.put<ApiSuccessResponse<IntegrationChannel>>(
    `/integrations/channels/${channelId}`,
    payload,
  );
  return data.data;
}

export async function testIntegrationChannel(channelId: number): Promise<TestChannelResult> {
  const { data } = await apiClient.post<ApiSuccessResponse<TestChannelResult>>(
    `/integrations/channels/${channelId}/test`,
  );
  return data.data;
}

export async function createChannelPairingCode(payload: {
  channel_type: string;
  external_identifier?: string;
}): Promise<PairingCodeResult> {
  const { data } = await apiClient.post<ApiSuccessResponse<PairingCodeResult>>(
    '/integrations/pairing-code',
    payload,
  );
  return data.data;
}

export async function getChannelIdentities(): Promise<ChannelIdentity[]> {
  const { data } = await apiClient.get<ApiSuccessResponse<ChannelIdentity[]>>(
    '/integrations/identities',
  );
  return data.data;
}

export async function getWebhookLogs(
  page = 1,
  channelType?: string,
): Promise<ApiPaginatedResponse<WebhookLogItem>> {
  const { data } = await apiClient.get<ApiPaginatedResponse<WebhookLogItem>>('/integrations/logs', {
    params: {
      page,
      per_page: 10,
      ...(channelType ? { channel_type: channelType } : {}),
    },
  });
  return data;
}

export async function replayWebhookLog(logId: number): Promise<ReplayWebhookResult> {
  const { data } = await apiClient.post<ApiSuccessResponse<ReplayWebhookResult>>(
    `/integrations/logs/${logId}/replay`,
  );
  return data.data;
}
