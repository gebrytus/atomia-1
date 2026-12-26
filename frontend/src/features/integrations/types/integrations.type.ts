export interface IntegrationChannel {
  id: number;
  channel_type: string;
  name: string;
  webhook_endpoint: string | null;
  secret_env_var: string | null;
  is_active: boolean | number;
  credentials_configured: boolean;
}

export interface UpdateChannelPayload {
  name?: string;
  webhook_endpoint?: string | null;
  is_active: boolean;
}

export interface TestChannelResult {
  channel_type: string;
  ok: boolean;
  status: string;
  log_id: number;
}

export interface PairingCodeResult {
  channel_type: string;
  pairing_code: string;
  external_identifier: string;
}

export interface ChannelIdentity {
  id: number;
  user_id: number;
  user_name: string;
  user_email: string;
  channel_type: string;
  external_identifier: string;
  verified_at: string | null;
}

export interface WebhookLogItem {
  id: number;
  channel_type: string;
  direction: string;
  idempotency_key: string;
  http_status: number | null;
  latency_ms: number;
  status: string;
  created_at: string;
}

export interface ReplayWebhookResult {
  original_log_id: number;
  replay_log_id: number;
  status: string;
}
