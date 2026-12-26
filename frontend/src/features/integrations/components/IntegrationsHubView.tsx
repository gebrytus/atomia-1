import { ChannelsAndPairingSection } from '@/features/integrations/components/ChannelsAndPairingSection';
import { WebhookLogsTable } from '@/features/integrations/components/WebhookLogsTable';
import {
  useChannelIdentitiesQuery,
  useIntegrationChannelsQuery,
} from '@/features/integrations/hooks/useIntegrations';
import { PageTemplate } from '@/shared/components/layout/PageTemplate';
import { StatePanel } from '@/shared/components/ui/StatePanel';

export function IntegrationsHubView() {
  const channelsQuery = useIntegrationChannelsQuery();
  const identitiesQuery = useChannelIdentitiesQuery();

  if (channelsQuery.isPending) {
    return (
      <PageTemplate
        title="Integrasi Kanal & Repositori"
        subtitle="Kelola koneksi Bot Telegram, WhatsApp Gateway, GitHub, GitLab, dan pengiriman ulang webhook."
      >
        <StatePanel variant="loading" title="Memuat kanal integrasi..." />
      </PageTemplate>
    );
  }

  if (channelsQuery.isError) {
    return (
      <PageTemplate
        title="Integrasi Kanal & Repositori"
        subtitle="Kelola koneksi Bot Telegram, WhatsApp Gateway, GitHub, GitLab, dan pengiriman ulang webhook."
      >
        <StatePanel
          variant="error"
          onAction={() => {
            void channelsQuery.refetch();
            void identitiesQuery.refetch();
          }}
        />
      </PageTemplate>
    );
  }

  const channels = channelsQuery.data ?? [];
  const identities = identitiesQuery.data ?? [];

  return (
    <PageTemplate
      title="Integrasi Kanal & Repositori"
      subtitle="Kelola konektor Bot Telegram, WhatsApp, GitHub, GitLab, pairing akun, dan inspeksi webhook."
      metrics={[
        {
          label: 'Kanal Terdaftar',
          value: channels.length,
          helper: 'Telegram, WhatsApp, GitHub, GitLab',
        },
        {
          label: 'Kanal Aktif',
          value: channels.filter((item) => Boolean(item.is_active)).length,
          helper: 'Siap menerima dan mengirim event',
        },
        {
          label: 'Akun Terhubung',
          value: identities.filter((item) => item.verified_at !== null).length,
          helper: 'Identitas karyawan terverifikasi',
        },
        {
          label: 'Verifikasi Signature',
          value: 'Aktif',
          helper: 'HMAC-SHA256 & Secret Header',
        },
      ]}
    >
      <ChannelsAndPairingSection channels={channels} />
      <WebhookLogsTable />
    </PageTemplate>
  );
}
