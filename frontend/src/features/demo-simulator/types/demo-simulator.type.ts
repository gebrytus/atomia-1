export interface DemoStateSnapshot {
  ready: boolean;
  project_id?: number;
  project_name: string | null;
  active_date: string;
  in_progress_tasks: number;
  pull_ahead_tasks: number;
  completed_tasks: number;
  auto_git_evidences: number;
  pending_hrd_reviews: number;
  webhook_logs_count: number;
  workload_recommendations_count: number;
}

export interface DemoStageResponse {
  stage: string;
  state: DemoStateSnapshot;
}

export type DemoActionEndpoint =
  | 'simulate-0400'
  | 'simulate-git-pr'
  | 'simulate-1200'
  | 'simulate-1700'
  | 'simulate-burnout'
  | 'reset';
