import { apiClient } from '@/shared/services/api';
import type { ApiPaginatedResponse, ApiSuccessResponse } from '@/shared/types/api-response.type';
import type {
  AiAgentConfig,
  AiExecutionLog,
  AiMemoryItem,
  AiPromptVersion,
  AiProviderOverview,
  AiProviderSyncResult,
  CreateAiPromptPayload,
  UpdateAiAgentPayload,
} from '@/features/ai-center/types/ai-center.type';

export async function getAiProvider(): Promise<AiProviderOverview> {
  const { data } = await apiClient.get<ApiSuccessResponse<AiProviderOverview>>('/ai/providers');
  return data.data;
}

export async function syncAiProviderModels(): Promise<AiProviderSyncResult> {
  const { data } = await apiClient.post<ApiSuccessResponse<AiProviderSyncResult>>(
    '/ai/providers/sync-models',
  );
  return data.data;
}

export async function getAiAgentConfigs(): Promise<AiAgentConfig[]> {
  const { data } = await apiClient.get<ApiSuccessResponse<AiAgentConfig[]>>('/ai/configs');
  return data.data;
}

export async function updateAiAgentConfig(
  agentKey: string,
  payload: UpdateAiAgentPayload,
): Promise<AiAgentConfig> {
  const { data } = await apiClient.put<ApiSuccessResponse<AiAgentConfig>>(
    `/ai/configs/${agentKey}`,
    payload,
  );
  return data.data;
}

export async function getAiPrompts(agentKey?: string): Promise<AiPromptVersion[]> {
  const { data } = await apiClient.get<ApiSuccessResponse<AiPromptVersion[]>>('/ai/prompts', {
    params: agentKey ? { agent_key: agentKey } : undefined,
  });
  return data.data;
}

export async function createAiPromptVersion(
  payload: CreateAiPromptPayload,
): Promise<AiPromptVersion> {
  const { data } = await apiClient.post<ApiSuccessResponse<AiPromptVersion>>(
    '/ai/prompts',
    payload,
  );
  return data.data;
}

export async function activateAiPromptVersion(promptId: number): Promise<AiPromptVersion> {
  const { data } = await apiClient.patch<ApiSuccessResponse<AiPromptVersion>>(
    `/ai/prompts/${promptId}/activate`,
  );
  return data.data;
}

export async function getAiExecutionLogs(
  page = 1,
  agentKey?: string,
): Promise<ApiPaginatedResponse<AiExecutionLog>> {
  const { data } = await apiClient.get<ApiPaginatedResponse<AiExecutionLog>>('/ai/logs', {
    params: {
      page,
      per_page: 10,
      ...(agentKey ? { agent_key: agentKey } : {}),
    },
  });
  return data;
}

export async function getAiMemories(): Promise<AiMemoryItem[]> {
  const { data } = await apiClient.get<ApiSuccessResponse<AiMemoryItem[]>>('/ai/memories');
  return data.data;
}
