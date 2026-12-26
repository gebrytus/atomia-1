import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { getDemoState, runDemoAction } from '@/features/demo-simulator/api/demoSimulator.api';
import type { DemoActionEndpoint } from '@/features/demo-simulator/types/demo-simulator.type';
import { QUERY_KEYS } from '@/shared/constants/query-keys';
import { ToastVariant, useToastStore } from '@/shared/stores/useToastStore';
import { handleApiError } from '@/shared/utils/error-handler';

export function useDemoStateQuery(enabled: boolean) {
  return useQuery({
    queryKey: QUERY_KEYS.demo.state,
    queryFn: getDemoState,
    enabled,
  });
}

export function useDemoStageMutation() {
  const queryClient = useQueryClient();
  const pushToast = useToastStore((state) => state.pushToast);

  return useMutation({
    mutationFn: (action: DemoActionEndpoint) => runDemoAction(action),
    onSuccess: (res) => {
      queryClient.setQueryData(QUERY_KEYS.demo.state, res.state);
      void queryClient.invalidateQueries({ queryKey: ['integrations', 'logs'] });
      void queryClient.invalidateQueries({ queryKey: ['ai', 'logs'] });
      pushToast(res.stage, ToastVariant.Success);
    },
    onError: (err) => {
      handleApiError(err, 'Gagal menjalankan tahap simulasi demo.');
    },
  });
}
