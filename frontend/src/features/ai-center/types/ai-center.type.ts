export interface AiProviderOverview {
  slug: string;
  name: string;
  base_url: string;
  is_active: boolean;
  model_count: number;
  available_models: string[];
  last_synced_at: string | null;
}

export interface AiProviderSyncResult {
  provider: string;
  base_url: string;
  model_count: number;
  models: string[];
}

export interface AiAgentConfig {
  agent_key: string;
  display_name: string;
  primary_model: string;
  fallback_model: string | null;
  temperature: number;
  max_tokens: number;
  native_json_mode: boolean;
  is_active: boolean;
  active_prompt_version: number | null;
}

export interface UpdateAiAgentPayload {
  primary_model: string;
  fallback_model: string | null;
  temperature: number;
  max_tokens: number;
  is_active?: boolean;
}

export interface AiPromptVersion {
  id: number;
  agent_key: string;
  version: number;
  system_prompt: string;
  user_prompt_template: string;
  is_active: boolean | number;
  created_at: string;
}

export interface CreateAiPromptPayload {
  agent_key: string;
  system_prompt: string;
  user_prompt_template: string;
  activate: boolean;
}

export interface AiExecutionLog {
  id: number;
  agent_key: string;
  model_used: string;
  used_fallback: boolean | number;
  status: string;
  latency_ms: number;
  prompt_tokens: number;
  completion_tokens: number;
  error_message: string | null;
  created_at: string;
}

export interface AiMemoryItem {
  id: number;
  scope_type: string;
  scope_id: number;
  agent_key: string;
  memory_summary: string;
  importance_score: number;
  updated_at: string;
}
