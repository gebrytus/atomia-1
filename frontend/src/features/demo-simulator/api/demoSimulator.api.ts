import type {
  DemoActionEndpoint,
  DemoStageResponse,
  DemoStateSnapshot,
} from '@/features/demo-simulator/types/demo-simulator.type';
import { apiClient } from '@/shared/services/api';
import type { ApiSuccessResponse } from '@/shared/types/api-response.type';

export async function getDemoState(): Promise<DemoStateSnapshot> {
  const { data } = await apiClient.get<ApiSuccessResponse<DemoStateSnapshot>>('/demo/state');
  return data.data;
}

export async function runDemoAction(action: DemoActionEndpoint): Promise<DemoStageResponse> {
  const { data } = await apiClient.post<ApiSuccessResponse<DemoStageResponse>>(`/demo/${action}`);
  return {
    stage: data.message,
    state: data.data.state,
  };
}
